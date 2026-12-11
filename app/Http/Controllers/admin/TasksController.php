<?php

namespace App\Http\Controllers\admin;

use Exception;
use Carbon\Carbon;
use App\Models\Payments;
use App\Models\Transaction;
use App\Models\Task;
use App\Models\Team;
use App\Models\Order;
use App\Models\Point;
use App\Models\Teams;
use App\Models\Driver;
use App\Models\Pricing;
use App\Models\Task_Ad;
use App\Models\Vehicle;
use App\Models\Customer;
use App\Models\Wallet;
use App\Models\Settings;
use App\Helpers\IpHelper;
use App\Models\Form_Field;
use App\Helpers\FileHelper;
use App\Models\Tag_Pricing;
use App\Models\Task_History;
use App\Models\Task_Points;
use Illuminate\Http\Request;
use App\Models\Form_Template;
use App\Models\Tag_Customers;
use Ramsey\Uuid\Type\Decimal;
use App\Models\Pricing_Method;
use App\Services\MapboxService;
use Barryvdh\DomPDF\Facade\Pdf;
use App\Models\Pricing_Customer;
use App\Models\Pricing_Geofence;
use App\Models\Pricing_Template;
use App\Models\Wallet_Transaction;
use App\Models\UserCommission;
use App\Models\UserWallet;
use App\Models\UserWalletTransaction;
use App\Http\Controllers\admin\UserWalletsController;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use App\Http\Controllers\Controller;
use App\Services\TaskPricingService;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use App\Jobs\SendEmailNotificationJob;
use App\Models\Team_Wallet;
use App\Models\Team_Wallet_Transaction;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\FunctionsController;
use Illuminate\Support\Facades\Mail;
use App\Mail\NotificationMail;
use App\Models\User;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use App\Services\NotificationService;
use App\Services\PdfService;
use App\Services\SignitService;
use Illuminate\Support\Str;
use App\Models\TaskClaimRequest;
use Illuminate\Support\Facades\Hash;
use App\Models\ActivityLog;

class TasksController extends Controller
{
    protected $pdfService;

    public function __construct(PdfService $pdfService)
    {
        $this->middleware('permission:view_tasks', ['only' => ['index', 'getData', 'indexList', 'getListData', 'getEligibleDriversForWhatsApp', 'checkGoTechTaskStatus']]);
        $this->middleware('permission:create_tasks', ['only' => ['store', 'duplicateTask', 'fixTeamConnection']]);
        $this->middleware('permission:edit_tasks', ['only' => ['edit', 'update']]);
        $this->middleware('permission:submit_tasks_gotech|edit_tasks', ['only' => ['getEligibleGoTechTasks', 'submitTaskToGoTech', 'batchSubmitToGoTech']]);
        $this->middleware('permission:cancel_tasks_gotech|edit_tasks', ['only' => ['cancelGoTechTask']]);
        $this->middleware('permission:force_update_tasks', ['only' => ['forceEdit', 'forceUpdate', 'verifyForceEditPassword']]);
        $this->middleware('permission:show_tasks', ['only' => ['showDetails', 'show']]);
        $this->middleware('permission:delete_tasks', ['only' => ['destroy']]);
        $this->middleware('permission:status_tasks', ['only' => ['chang_status', 'taskAddNote', 'dropTask']]);
        $this->middleware('permission:assign_tasks', ['only' => ['getToAssign', 'assign', 'broadcastTaskToDriversWhatsApp']]);
        $this->middleware('permission:pricing_tasks', ['only' => ['editPricing', 'updatePricing']]);
        $this->middleware('permission:close_tasks', ['only' => ['closeTask']]);
        $this->middleware('permission:refund_tasks', ['only' => ['refundTask']]);
        $this->middleware('permission:pay_tasks', ['only' => ['paymentInfo', 'confirmPayment', 'cancelPayment', 'paymentRequestInfo']]);
        $this->middleware('permission:cancel_paid_tasks', ['only' => ['cancelPaidPayment']]);

        $this->pdfService = $pdfService;
    }

    public function index()
    {
        $customers = Auth::user()->customers;
        if (Auth::user()->can('mange_customers')) {
            $customers = Customer::where('status', 'active')->get();
        }
        $vehicles = Vehicle::all();
        $templates = Form_Template::all();
        $teams = Teams::all(); // Add teams for filtering
        $task_template = Settings::where('key', 'task_template')->first();
        $task_from_template = Settings::where('key', 'task_from_port_template')->first();
        $task_to_template = Settings::where('key', 'task_to_port_template')->first();
        $brokers = User::where('status', 'active')->where('investor', 0)->get();
        return view('admin.tasks.index', compact('customers', 'vehicles', 'templates', 'teams', 'task_template', 'task_from_template', 'task_to_template', 'brokers'));
    }

    public function getData(Request $request)
    {
        $query = Task::with('points', 'customer', 'user', 'driver', 'driver.team', 'vehicle_size.type.vehicle', 'investor');

        if ($request->has('search') && !empty($request->search)) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('id', 'ILIKE', '%' . $search . '%');
            });
        }

        // Date range filter (replaces single date filter)
        if (
            $request->has('from_date') && $request->has('to_date') &&
            !empty($request->from_date) && !empty($request->to_date)
        ) {
            $query->whereBetween('created_at', [
                Carbon::parse($request->from_date)->startOfDay(),
                Carbon::parse($request->to_date)->endOfDay()
            ]);
        }

        // Owner type filter
        if ($request->has('owner') && !empty($request->owner)) {
            if ($request->owner === 'admin') {
                $query->whereNotNull('user_id')->whereNull('customer_id');
            } elseif ($request->owner === 'customer') {
                $query->whereNotNull('customer_id');
            }
        }

        // Team filter
        if ($request->has('team') && !empty($request->team)) {
            $query->whereHas('driver', function ($q) use ($request) {
                $q->where('team_id', $request->team);
            });
        }

        // Driver filter
        if ($request->has('driver') && !empty($request->driver)) {
            $query->where('driver_id', $request->driver);
        }

        $query->orderBy('id', 'DESC');
        $tasks = $query->get();

        $unassignedStatuses = ['in_progress', 'pending_payment', 'payment_failed', 'advertised'];
        $assignedStatuses = ['assign', 'started', 'in pickup point', 'loading', 'in the way', 'in delivery point', 'invoiced', 'unloading'];
        $completedStatuses = ['completed', 'canceled', 'refund'];

        $grouped = [
            'unassigned' => [],
            'assigned' => [],
            'completed' => [],
        ];

        foreach ($tasks as $task) {
            $customer = $task->customer;
            $user = $task->user;
            $driver = $task->driver;

            $avatar = $customer && $customer->avatar
                ? asset('storage/' . $customer->avatar)
                : asset('assets/img/person.png');

            $item = [
                'id' => $task->id,
                'customer_task_number' => $task->customer_task_number,
                'name' => $customer ? $customer->name : ($user->name ?? 'غير معروف'),
                'owner' => $customer ? 'customer' : 'admin',
                'status' => $task->status,
                'conditions' => $task->conditions,
                'avatar' => $avatar,
                'point' => $task->point()->where('type', 'pickup')->first(),
                'signature_status' => $task->signature_status,
                'signature_request_id' => $task->signature_request_id,
                'driver_cancel' => $task->driver_cancel,
                'driver_cancel_reason' => $task->driver_cancel_reason,
                'customer_cancel_reason' => $task->customer_cancel_reason,
                'is_b2b' => $task->pricing_type === 'b2b',
                'vehicle_info' => $task->vehicle_size ? [
                    'truck_name' => $task->vehicle_size->type->vehicle->name ?? '-',
                    'type' => $task->vehicle_size->type->name ?? '-',
                    'size' => $task->vehicle_size->name ?? '-',
                ] : null,
                'investor_name' => $task->investor ? $task->investor->name : null,
                'gotech_status' => $task->gotech_status,
                'gotech_task_number' => $task->gotech_task_number,
                'gotech_funding_amount' => $task->gotech_funding_amount,
            ];

            if ($driver) {
                $item['driver'] = [
                    'id' => $driver->id,
                    'name' => $driver->name,
                    'phone' => $driver->phone,
                    'phone_code' => $driver->phone_code,
                    'avatar' => $driver->image ? asset('storage/' . $driver->image) : asset('assets/img/person.png'),
                    'team' => $driver->team ? $driver->team->name : null,
                ];
            }

            if (in_array($task->status, $unassignedStatuses)) {
                $grouped['unassigned'][] = $item;
            } elseif (in_array($task->status, $assignedStatuses)) {
                $grouped['assigned'][] = $item;
            } elseif (in_array($task->status, $completedStatuses)) {
                $grouped['completed'][] = $item;
            }
        }

        return response()->json(['data' => $grouped]);
    }

    public function show($id)
    {
        $task = Task::with(['point', 'customer', 'driver'])->findOrFail($id);

        return response()->json([
            'success' => true,
            'data' => [
                'id' => $task->id,
                'customer_task_number' => $task->customer_task_number,
                'status' => $task->status,
                'driver' => $task->driver->name ?? "",
                'team' => $task->team->name ?? "",
                'order_id' => $task->order_id ?? "",
                'created_at' => $task->created_at->toDateTimeString(),
                'owner' => $task->owner,
                'total_price' => $task->total_price,
                'conditions' => $task->conditions,
                'commission' => $task->commission,
                'driver_cancel' => $task->driver_cancel,
                'driver_cancel_reason' => $task->driver_cancel_reason,
                'customer_cancel' => $task->customer_cancel,
                'customer_cancel_reason' => $task->customer_cancel_reason,
                'is_b2b' => $task->pricing_type === 'b2b',
                'pickup' => $task->pickup,
                'delivery' => $task->delivery,
                'driver_id' => $task->driver_id,
                'driver' => $task->driver ? $task->driver->name : null,


                'point' => [
                    'latitude' => $task->pickup->latitude ?? null,
                    'longitude' => $task->pickup->longitude ?? null,
                    'address' => $task->pickup->address ?? null,
                ],

                'customer' => [
                    'owner' => $task->owner,
                    'name' => $task->owner == "customer" ? optional($task->customer)->name : optional($task->user)->name,
                    'phone' => $task->owner == "customer" ? optional($task->customer)->phone : optional($task->user)->phone,
                    'email' => $task->owner == "customer" ? optional($task->customer)->email : optional($task->user)->email,
                    'address' => $task->owner == "customer" ? optional($task->customer)->company_address : '',
                ],

                'driver' => $task->driver ? [
                    'name' => optional($task->driver)->name,
                    'phone' => optional($task->driver)->phone_code . optional($task->driver)->phone,
                    'whatsapp' => $task->driver->full_whatsapp_number ? str_replace('+', '', $task->driver->full_whatsapp_number) : 'Not provided',
                    'email' => optional($task->driver)->email,
                    'image' => optional($task->driver)->image,
                ] : null,

                'history' => $task->history
                    ->sortByDesc('id') // ✅ الترتيب بحسب ID من الأعلى إلى الأدنى
                    ->map(function ($val) {
                        return [
                            'type' => $val->action_type,
                            'description' => $val->description,
                            'date' => $val->created_at->format('F, Y-d H:i'),
                            'user' => optional($val->user)->name,
                            'driver' => optional($val->driver)->name,
                            'file' => $val->file_path
                                ? [
                                    'url' => asset('storage/' . $val->file_path),
                                    'type' => pathinfo($val->file_path, PATHINFO_EXTENSION),
                                    'name' => basename($val->file_path),
                                ]
                                : null,
                            'color' => match ($val->action_type) {
                                'added' => 'success',
                                'updated' => 'info',
                                'assign' => 'primary',
                                'canceld' => 'danger',
                                default => 'secundary',
                            }
                        ];
                    })
                    ->values()
            ]


        ]);
    }

    public function chang_status(Request $req)
    {
        $validator = Validator::make($req->all(), [
            'id' => 'required|exists:tasks,id',
            'status' => 'required|in:in_progress,started,in pickup point,loading,in the way,in delivery point,unloading,completed,invoiced,canceled',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'type' => 'error', 'message' => $req->id]);
        }

        try {
            $find = Task::find($req->id);
            $status = $find->status;
            $user = auth()->user();
            if (!$user || !$user->checkTask($req->id)) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
            }
            if ($find->status === 'advertised') {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('This Task is in advertised mode you can not change status')]);
            }
            if ($find->closed) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('This Task is already closed')]);
            }
            $data = [
                'status' => $req->status
            ];
            if ($req->status === 'completed') {
                $data['completed_at'] = now();

                // If task is paid via Mtahd Escrow, release funds to platform account
                if ($find->isMtahdEscrow() && $find->amnn_deal_status === 'paid') {
                    try {
                        app(\App\Services\MtahdEscrowTaskService::class)->releaseTaskEscrow($find);
                    } catch (\Exception $e) {
                        \Illuminate\Support\Facades\Log::error("Mtahd auto-release error on admin task completion #{$find->id}: " . $e->getMessage());
                    }
                }

                // If task was funded via Go-Tech, notify Go-Tech of task completion
                if ($find->gotech_status === 'funded') {
                    try {
                        app(\App\Services\GoTechService::class)->completeTask('TASK-' . $find->id);
                        $data['gotech_status'] = 'completed';
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error("GoTech auto-complete error on task completion #{$find->id}: " . $e->getMessage());
                    }
                }
            }

            if (in_array($req->status, ['canceled', 'cancelled', 'rejected'])) {
                // If task is pending funding in Go-Tech, cancel it from the investment market
                if ($find->gotech_status === 'pending_funding') {
                    try {
                        app(\App\Services\GoTechService::class)->cancelTask('TASK-' . $find->id);
                        $data['gotech_status'] = 'cancelled';
                    } catch (\Throwable $e) {
                        \Illuminate\Support\Facades\Log::error("GoTech auto-cancel error on task cancellation #{$find->id}: " . $e->getMessage());
                    }
                }

                // تسوية مالية عكسية فورية لمحفظة الاستثمار وعمولات المستثمر والوسطاء والشركاء إذا كانت المهمة ممولة
                try {
                    app(\App\Services\InvestorPaymentService::class)->reverseAndRefundCanceledTask($find, auth()->user(), 'إلغاء المهمة وتغيير حالتها إلى ' . $req->status);
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("Error reversing investor funds on task cancel #{$find->id}: " . $e->getMessage());
                }
            }

            $done = $find->update($data);

            $userIp = IpHelper::getUserIpAddress();
            $history = [
                [
                    'action_type' => $req->status,
                    'description' => 'Change status from ' . $status . 'to ' . $find->status,
                    'ip' => $userIp,
                    'user_id' => Auth::user()->id
                ]
            ];
            $find->history()->createMany($history);
            if (!$done) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => 'error to Change Task Status']);
            }


            // رسائل مخصصة لكل نوع مستخدم
            $notiMessages = [
                'user' => [
                    'title' => '📌 تحديث حالة المهمة الخاصة بك',
                    'msg' => "تم تحديث حالة المهمة رقم #{$find->id} من '{$status}' إلى '{$find->status}'."
                ],
                'customer' => [
                    'title' => 'تحديث حالة طلبك',
                    'msg' => "تم تغيير حالة المهمة رقم #{$find->id} من '{$status}' إلى '{$find->status}'."
                ],
                'driver' => [
                    'title' => 'تحديث حالة المهمة الخاصة المعينة لك',
                    'msg' => "تم تغيير حالة المهمة رقم #{$find->id} من '{$status}' إلى '{$find->status}'."
                ],
            ];

            // قائمة المستلمين: [نوع => IDs]
            $recipients = [
                'user' => [
                    $find->user_id,
                    optional(
                        User::select('id')->where('email', config('app.admin_email', 'info@safedest.com'))->first()
                    )->id
                ],
                'customer' => [$find->customer_id],
            ];

            // ✨ إذا كان هناك سائق مرتبط بالمهمة أضفه
            if (!empty($find->driver_id)) {
                $recipients['driver'] = [$find->driver_id];
            }


            foreach ($recipients as $type => $ids) {
                // نظّف المصفوفة من null
                $ids = array_filter($ids);

                if (!empty($ids) && isset($notiMessages[$type])) {
                    app(\App\Services\NotificationService::class)->send(
                        $type,
                        $ids, // هنا صارت كلها مصفوفة IDs صحيحة
                        $notiMessages[$type]['title'],
                        $notiMessages[$type]['msg'],
                        '/images/admin-icon.png',
                        '/images/banner.png',
                        "tasks/{$find->id}",
                        'task_status'
                    );
                }
            }

            // Notify Team Users
            app(\App\Services\NotificationService::class)->notifyTeamUsers(
                $find,
                'تحديث حالة المهمة',
                "تغيرت حالة المهمة رقم #{$find->id} إلى: " . __($req->status),
                "/tasks/{$find->id}"
            );

            return response()->json(['status' => 1, 'type' => 'success', 'message' => 'Task Status changed']);
        } catch (Exception $ex) {
            return response()->json(['status' => 2, 'type' => 'error', 'message' => $ex->getMessage()]);
        }
    }

    public function taskAddNote(Request $req)
    {
        $validator = Validator::make($req->all(), [
            'description' => 'nullable|string|required_without:file',
            'file' => 'nullable|file|max:10240|required_without:description',
            'task' => 'required|exists:tasks,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'error' => $validator->errors()
            ]);
        }

        DB::beginTransaction();
        try {

            $find = Task::findOrFail($req->task);
            $user = auth()->user();
            if (!$user || !$user->checkTask($find->id)) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
            }

            $filePath = null;
            $fileType = null;

            if ($req->hasFile('file')) {
                $file = $req->file('file');

                // إنشاء بادئة عشوائية مكونة من أرقام فقط (مثلاً: 4 أرقام)
                $prefix = rand(1000, 9999);

                // الحصول على الاسم الأصلي للملف
                $originalName = $file->getClientOriginalName();

                // اسم الملف النهائي: بادئة-الاسم_الأصلي
                $fileName = $prefix . '-' . $originalName;

                // حفظ الملف في مجلد 'task_histories' داخل التخزين العام
                $filePath = $file->storeAs('task_histories', $fileName, 'public');

                // استخراج نوع الملف (الامتداد)
                $fileType = $file->getClientOriginalExtension();
            }
            Task_History::create([
                'task_id' => $req->task,
                'description' => $req->description,
                'file_path' => $filePath,
                'file_type' => $fileType,
                'user_id' => Auth::user()->id,
                'action_type' => 'added',
            ]);

            $task = Task::find($req->task);
            if ($task) {
                // رسائل مخصصة لكل نوع
                $notifications = [
                    'user' => [
                        'title' => 'إضافة ملاحظة للمهمة',
                        'msg' => "تمت إضافة ملاحظة إلى مهمتك رقم #{$task->id}"
                    ],
                    'customer' => [
                        'title' => 'تحديث على المهمة الخاصة بك',
                        'msg' => "تمت إضافة ملاحظة على مهمتك رقم #{$task->id} من قِبل فريق العمل"
                    ],
                    'driver' => [
                        'title' => 'تنبيه للسائق',
                        'msg' => "تمت إضافة ملاحظة على المهمة رقم #{$task->id} التي تعمل عليها"
                    ],
                ];

                // قائمة المستلمين: [نوع => ID]
                $recipients = [
                    'user' => $task->user_id,
                    'customer' => $task->customer_id,
                    'driver' => $task->driver_id,
                ];

                foreach ($recipients as $type => $id) {
                    if ($id && isset($notifications[$type])) {
                        $noti = $notifications[$type];

                        app(\App\Services\NotificationService::class)->send(
                            $type,
                            [$id], // IDs المستلمين
                            $noti['title'],
                            $noti['msg'],
                            '/images/admin-icon.png',
                            '/images/banner.png',
                            "/tasks/{$task->id}",
                            'task_note' // نوع الإشعار
                        );
                    }
                }

            }



            DB::commit();
            return response()->json([
                'status' => 1,
                'success' => 'Task Note Added Successfully',
            ]);
        } catch (Exception $ex) {
            DB::rollBack();
            if ($req->hasFile('file')) {
                unlink($filePath);
            }
            return response()->json([
                'status' => 2,
                'error' => $ex->getMessage()
            ]);
        }
    }

    public function getToAssign($id)
    {
        try {
            $data = Task::findOrFail($id);
            if (!in_array($data->status, ['in_progress', 'advertised'])) {
                return response()->json([
                    'status' => 2,
                    'error' => __('This task cannot be modified in its current state'),
                ]);
            }
            $drivers = Driver::where('vehicle_size_id', $data->vehicle_size_id)
                ->where('status', 'active')
                ->get();
            $data->drivers = $drivers;
            return response()->json($data);
        } catch (Exception $ex) {
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }

    public function assign(Request $req)
    {
        $validator = Validator::make($req->all(), [
            'id' => 'required|exists:tasks,id',
            'driver' => 'required|exists:drivers,id',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 0, 'error' => $validator->errors()->toArray()]);
        }

        DB::beginTransaction();
        try {
            $data = Task::with(['customer', 'user', 'pickup', 'delivery', 'vehicle_size'])->find($req->id);

            if ($data->closed) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => 'This Task is already closed']);
            }

            if (!in_array($data->status, ['in_progress', 'advertised'])) {
                return response()->json([
                    'status' => 2,
                    'error' => __('This task cannot be modified in its current state'),
                ]);
            }

            $userIp = IpHelper::getUserIpAddress();
            $history = [
                [
                    'action_type' => 'assign',
                    'description' => 'assign task manual',
                    'ip' => $userIp,
                    'user_id' => Auth::user()->id,
                    'driver_id' => $req->task_driver
                ]
            ];

            if ($data->status === 'advertised') {
                if ($data->ad->status === 'running') {
                    $data->ad()->update([
                        'status' => 'closed'
                    ]);
                }
            }

            $data->driver_id = $req->driver;
            $data->status = 'assign';

            $driver = Driver::findOrFail($req->driver);


            if ($data->commission_type == 'dynamic') {
                $data->commission = $driver->calculateCommission($data->total_price);
            }

            $data->team_id = $driver->team_id ?? null;


            $data->history()->createMany($history);

            $data->save();

            // Auto-reject all pending claim requests for this task
            TaskClaimRequest::rejectAllPending($data->id, 'تم رفض الطلب تلقائياً - تم إسناد المهمة يدوياً من قبل الإدارة', Auth::id());


            // رسائل مخصصة لكل نوع
            $notifications = [
                'user' => [
                    'title' => 'تحديث على مهمتك',
                    'msg' => "تم تعيين المهمة رقم #{$data->id} إلى سائق لتنفيذها"
                ],
                'customer' => [
                    'title' => 'مهمتك قيد التنفيذ',
                    'msg' => "تم تعيين المهمة رقم #{$data->id} إلى سائق وسيتم تنفيذها قريبًا"
                ],
                'driver' => [
                    'title' => 'تم تعيين مهمة جديدة لك',
                    'msg' => "لقد تم تعيين المهمة رقم #{$data->id} لك، يرجى مراجعة التفاصيل والبدء في التنفيذ"
                ],
            ];

            // قائمة المستلمين: [نوع => ID]
            $recipients = [
                'user' => $data->user_id,
                'customer' => $data->customer_id,
                'driver' => $data->driver_id,
            ];

            foreach ($recipients as $type => $id) {
                if ($id && isset($notifications[$type])) {
                    $noti = $notifications[$type];

                    app(\App\Services\NotificationService::class)->send(
                        $type,
                        [$id], // IDs المستلمين
                        $noti['title'],
                        $noti['msg'],
                        '/images/admin-icon.png',
                        '/images/banner.png',
                        "/tasks/{$data->id}",
                        'task_note' // نوع الإشعار
                    );
                }
            }


            $task = Task::with(['customer', 'pickup', 'delivery', 'vehicle_size', 'order', 'user'])->findOrFail($req->id);
            $file_name = "#{$task->id}_{$task->customer?->name}_{$task->pickup->address}_{$task->delivery->address}";
            if ($task->driver) {
                $file_name .= "_{$task->driver->name}";
            }

            $pdfContent = $this->pdfService->generateRaw(
                'admin.tasks.report_pdf',
                ['task' => $task]
            );

            // تجهيز المرفق
            $attachments = [
                [
                    'data' => $pdfContent, // محتوى الـ PDF الخام
                    'as' => $file_name . '.pdf', // اسم الملف
                    'mime' => 'application/pdf', // نوع الملف
                ]
            ];
            // إرسال الإشعارات بالبريد الإلكتروني مع المرفقات
            $this->sendTaskAssignmentNotifications($data, $driver, $attachments);

            // 🟢 التوقيع الإلكتروني عبر Signit
            try {
                $signitService = app(SignitService::class);

                $signers = [
                    [
                        'name' => $driver->name,
                        'email' => $driver->email,
                        'label' => 'Driver Signature'
                    ],
                    [
                        'name' => $data->customer ? $data->customer->name : $data->user->name,
                        'email' => $data->customer ? $data->customer->email : $data->user->email,
                        'label' => 'Customer Signature'
                    ]
                ];

                $title = "بوليصة المهمة رقم #{$data->id}";

                // حفظ ملف مؤقت للإرسال
                $tempPath = storage_path("app/public/temp_task_{$data->id}.pdf");
                file_put_contents($tempPath, $pdfContent);

                // $signitResponse = $signitService->createSignatureRequest($tempPath, $signers, $title);
                Log::alert("print response");
                Log::alert($signitResponse);
                // تحديث المهمة بمعرف التوقيع
                if (isset($signitResponse['id'])) {
                    Log::alert("update signit data");
                    $data->update([
                        'signature_request_id' => $signitResponse['id'],
                        'signature_status' => 'pending'
                    ]);
                }
                Log::alert("Fnish response");


                // حذف الملف المؤقت
                if (file_exists($tempPath)) {
                    unlink($tempPath);
                }
            } catch (Exception $signitEx) {
            }

            // Notify Team Users
            app(\App\Services\NotificationService::class)->notifyTeamUsers(
                $data,
                'تم تعيين مهمة جديدة',
                "تم تعيين المهمة رقم #{$data->id} للسائق {$driver->name}",
                "/tasks/{$data->id}"
            );

            DB::commit();
            return response()->json(['status' => 1, 'success' => __('task assigned successfully')]);
        } catch (Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 0, 'error' => $ex->getMessage()]);
        }
    }

    public function dropTask(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'task_id' => 'required|exists:tasks,id',
            'reason' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'type' => 'error', 'message' => $validator->errors()->first()]);
        }

        try {
            $task = Task::findOrFail($request->task_id);

            if ($task->closed || in_array($task->status, ['completed', 'canceled', 'refund'])) {
                return response()->json([
                    'status' => 2,
                    'type' => 'error',
                    'message' => __('This task cannot be dropped in its current state.')
                ]);
            }

            $oldDriverId = $task->driver_id;

            // Drop the task
            $task->update([
                'driver_id' => null,
                'pending_driver_id' => null,
                'status' => 'in_progress'
            ]);

            // Add to history
            Task_History::create([
                'task_id' => $task->id,
                'action_type' => 'drop_task',
                'description' => 'Admin dropped task from driver. Reason: ' . ($request->reason ?? 'No reason provided'),
                'user_id' => Auth::id(),
                'driver_id' => $oldDriverId, // Log which driver it was dropped from
                'ip' => IpHelper::getUserIpAddress(),
            ]);

            return response()->json([
                'status' => 1,
                'type' => 'success',
                'message' => __('Task dropped from driver successfully.')
            ]);
        } catch (Exception $ex) {
            return response()->json(['status' => 2, 'type' => 'error', 'message' => $ex->getMessage()]);
        }
    }

    public function approveCancellation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'task_id' => 'required|exists:tasks,id',
            'cancel_task' => 'required|boolean',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'type' => 'error', 'message' => $validator->errors()->first()]);
        }

        DB::beginTransaction();
        try {
            $task = Task::findOrFail($request->task_id);
            $oldDriverId = $task->driver_id;

            if (!$task->driver_cancel) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => 'No pending cancellation request.']);
            }

            // Update Task meta
            $task->driver_cancel = false;
            $task->driver_cancel_reason = null;
            $task->driver_id = null;
            $task->pending_driver_id = null;

            if ($request->cancel_task) {
                $task->status = 'canceled';
                $description = 'Admin approved cancellation request and CANCELED the task.';

                // تسوية مالية عكسية فورية لمحفظة الاستثمار وعمولات المستثمر والوسطاء والشركاء إذا كانت المهمة ممولة
                try {
                    app(\App\Services\InvestorPaymentService::class)->reverseAndRefundCanceledTask($task, auth()->user(), 'موافقة الإدارة على طلب إلغاء السائق');
                } catch (\Throwable $e) {
                    \Illuminate\Support\Facades\Log::error("Error reversing investor funds on approve_cancellation #{$task->id}: " . $e->getMessage());
                }
            } else {
                $task->status = 'in_progress';
                $description = 'Admin approved cancellation request and DROPPED the task from driver.';
            }

            $task->save();

            // Log History
            Task_History::create([
                'task_id' => $task->id,
                'action_type' => 'approve_cancellation',
                'description' => $description,
                'user_id' => Auth::id(),
                'driver_id' => $oldDriverId,
                'ip' => IpHelper::getUserIpAddress(),
            ]);

            // Notify Driver
            if ($oldDriverId) {
                app(\App\Services\NotificationService::class)->send(
                    'driver',
                    [$oldDriverId],
                    'تم قبول طلب الإلغاء',
                    "تم قبول طلب إلغاء المهمة رقم #{$task->id}. تم إسقاط المهمة من حسابك.",
                    '/images/admin-icon.png',
                    '/images/banner.png',
                    "tasks/{$task->id}",
                    'task_cancellation_approved'
                );
            }

            DB::commit();
            return response()->json(['status' => 1, 'type' => 'success', 'message' => __('Cancellation request approved.')]);
        } catch (Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 2, 'type' => 'error', 'message' => $ex->getMessage()]);
        }
    }

    public function rejectCancellation(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'task_id' => 'required|exists:tasks,id',
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'type' => 'error', 'message' => $validator->errors()->first()]);
        }

        try {
            $task = Task::findOrFail($request->task_id);

            if (!$task->driver_cancel) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => 'No pending cancellation request.']);
            }

            $task->update([
                'driver_cancel' => false,
                'driver_cancel_reason' => null,
            ]);

            Task_History::create([
                'task_id' => $task->id,
                'action_type' => 'reject_cancellation',
                'description' => 'Admin rejected driver cancellation request.',
                'user_id' => Auth::id(),
                'driver_id' => $task->driver_id,
                'ip' => IpHelper::getUserIpAddress(),
            ]);

            // Notify Driver
            if ($task->driver_id) {
                app(\App\Services\NotificationService::class)->send(
                    'driver',
                    [$task->driver_id],
                    'تم رفض طلب الإلغاء',
                    "تم رفض طلب إلغاء المهمة رقم #{$task->id}. يرجى الاستمرار في تنفيذ المهمة.",
                    '/images/admin-icon.png',
                    '/images/banner.png',
                    "tasks/{$task->id}",
                    'task_cancellation_rejected'
                );
            }

            return response()->json(['status' => 1, 'type' => 'success', 'message' => __('Cancellation request rejected.')]);
        } catch (Exception $ex) {
            return response()->json(['status' => 2, 'type' => 'error', 'message' => $ex->getMessage()]);
        }
    }

    /**
     * تحقق من حالة التوقيع عبر Signit وتحديث قاعدة البيانات
     */
    public function verifySignatureStatus($id)
    {
        try {
            $task = Task::findOrFail($id);
            if (!$task->signature_request_id) {
                return response()->json([
                    'status' => 0,
                    'error' => __('No signature request found for this task')
                ]);
            }

            $signitService = app(SignitService::class);
            $statusResponse = $signitService->getSignatureStatus($task->signature_request_id);

            // استخراج الحالة من الاستجابة
            // نتحقق من وجود الحالة في الجذر أولاً ثم في الكائن المتداخل (كاحتياط)
            $newStatus = $statusResponse['status'] ?? ($statusResponse['signature_request']['status'] ?? 'pending');

            // تحويل حالات Signit لحالاتنا الداخلية (اختياري، هنا سنخزنها كما هي)
            $task->update(['signature_status' => $newStatus]);

            return response()->json([
                'status' => 1,
                'signature_status' => $newStatus,
                'message' => __('Signature status updated successfully')
            ]);

        } catch (Exception $e) {
            Log::error("Verify Signature Error for task #$id: " . $e->getMessage());
            return response()->json([
                'status' => 0,
                'error' => $e->getMessage()
            ]);
        }
    }

    public function store(Request $req, TaskPricingService $pricingService)
    {
        $validation = $pricingService->validateRequest($req);
        if (!$validation['status']) {
            return response()->json(['status' => 0, 'error' => $validation['errors']]);
        }

        try {
            $pricing = $pricingService->calculatePricing($req);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'error' => $e->getMessage()]);
        }

        if (!$pricing['status']) {
            return response()->json(['status' => 2, 'error' => $pricing['errors']]);
        }

        DB::beginTransaction();
        try {
            $userIp = IpHelper::getUserIpAddress();
            $data = $pricing['data'];
            $taskData = $pricing['task'];
            $ad = [];
            $history = [];

            $task = [
                'total_price' => $data['total_price'] ?? 0,
                'form_template_id' => $req->template,
                'user_id' => Auth::id(),
                'pricing_id' => $taskData['pricing'],
                'vehicle_size_id' => $taskData['vehicles'][0],
                'conditions' => $req->conditions,
                'sales_invoice_id' => $req->sales_invoice_id ?? null,
                'broker_id' => $req->broker_id ?? null,
                'broker_commission_type' => $req->broker_commission_type ?? null,
                'broker_commission_value' => $req->broker_commission_value ?? null,
            ];

            if ($req->filled('owner') && $req->owner === 'customer') {
                if (!Auth::user()->can('mange_customers')) {
                    $ownsCustomer = Auth::user()->customers()->where('id', $req->customer)->exists();
                    if (!$ownsCustomer) {
                        return response()->json([
                            'status' => 2,
                            'error' => ['You do not have permission to create task for this customer']
                        ]);
                    }
                }
                $task['customer_id'] = $req->customer;
            }

            $history = [
                [
                    'action_type' => 'created',
                    'description' => 'Create Task',
                    'ip' => $userIp,
                    'user_id' => Auth::user()->id
                ],
                [
                    'action_type' => 'in_progress',
                    'description' => 'Task in progress',
                    'ip' => $userIp,
                    'user_id' => Auth::user()->id
                ]
            ];

            if ($req->filled('manual_total_pricing')) {
                $task['total_price'] = $req->manual_total_pricing;
                $task['pricing_type'] = 'manual';
                $data['manual_pricing'] = $req->manual_total_pricing;
            }

            if ($req->filled('created_at')) {
                $task['created_at'] = $req->created_at;
            }




            if ($req->filled('task_driver')) {
                $task['driver_id'] = $req->task_driver;
                $task['team_id'] = $driver->team_id ?? null;
                $driver = Driver::findOrFail($task['driver_id']);
                $task['commission'] = $driver->calculateCommission($task['total_price']);
                $task['status'] = 'assign';
                $history[] = [
                    'action_type' => 'assigned',
                    'description' => 'assign task manual ',
                    'ip' => $userIp,
                    'user_id' => Auth::id(),
                    'driver_id' => $req->task_driver
                ];
            }

            if (isset($data['service_commission']) && $data['service_commission'] !== '') {
                if ($taskData['method'] != 0 && $data['service_commission'] > $task['total_price']) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => __('Commission cannot be greater than total price')]);
                }
                $task['commission_type'] = 'manual';
                $task['commission'] = $data['service_commission'];
                $data['manual_commission'] = $data['service_commission'];
            }



            if ($req->filled('manual_commission')) {
                if ($taskData['method'] != 0 && $req->manual_commission > $task['total_price']) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => __('Commission cannot be greater than total price')]);
                }
                $task['commission_type'] = 'manual';
                $task['commission'] = $req->manual_commission;
                $data['manual_commission'] = $req->manual_commission;
            }


            if ($req->filled('pricing_details')) {
                $details = $req->pricing_details ?? [];
                $sumDetails = collect($details)->sum(function ($item) {
                    return is_numeric($item['amount'] ?? null) ? $item['amount'] : 0;
                });
                if ($taskData['method'] != 0 && $sumDetails > $task['total_price']) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => __('Pricing details total cannot be greater than total price')]);
                }
                $task['pricing_details'] = $details;
            }

            if ($taskData['method'] == 0) {
                if (isset($taskData['vehicles_quantity']) && $taskData['vehicles_quantity'] > 1) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => __('You can create Task AD for just one task')]);
                }
                if ($req->filled('task_driver')) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => __('You can not assign driver to advertised Task')]);
                }
                $task['total_price'] = 0;
                $task['pricing_type'] = 'manual';
                $task['status'] = 'advertised';

                if (!$req->filled('max_price') || !$req->filled('min_price')) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => __('You must set min and max price for advertised task')]);
                }
                if ($req->max_price < $req->min_price) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => __('Max price must be greater than min price')]);
                }

                if ($req->min_price < 0 || $req->max_price < 0) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => __('Min price must be greater than 0')]);
                }


                $ad = [
                    'highest_price' => $req->max_price,
                    'lowest_price' => $req->min_price,
                    'description' => $req->note_price ?? '',
                    'included' => $req->included ?? false,
                    'service_commission_type' => ($data['service_commission_type'] === 'percentage' ? 0 : 1) ?? 0,
                    'service_commission' => $data['service_tax_commission'] ?? 0,
                    'vat_commission' => $data['vat_commission'] ?? 0,
                ];

                $history[] = [
                    'action_type' => 'advertised',
                    'description' => 'set as Advertised',
                    'ip' => $userIp,
                    'user_id' => Auth::user()->id,
                ];
                $task['driver_id'] = null;
            }

            if (isset($taskData['vehicles_quantity']) && $taskData['vehicles_quantity'] > 1) {
                $order = Order::create([
                    'customer_id' => $task['customer_id'] ?? null,
                    'user_id' => Auth::id(),
                ]);
                if (!$order) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => 'Errors to create the tasks Collection']);
                }
                $task['order_id'] = $order->id;
            }

            $structuredFields = [];
            $filesToDelete = [];
            $origenToDelete = [];

            if ($req->filled('template')) {
                $data['form_template_id'] = $req->template;
                $template = Form_Template::with('fields')->find($req->input('template'));

                foreach ($template->fields as $field) {
                    $fieldName = $field->name;
                    $fieldType = $field->type;

                    if ($fieldType === 'file_expiration_date') {
                        $fileFieldName = $fieldName . '_file';
                        $expirationFieldName = $fieldName . '_expiration';

                        if ($req->hasFile("additional_fields.$fileFieldName")) {
                            $path = FileHelper::uploadFile($req->file("additional_fields.$fileFieldName"), 'tasks/files');
                            $origenToDelete[] = $path;
                            $filesToDelete[] = $path;
                            $structuredFields[$fieldName] = [
                                'label' => $field->label,
                                'value' => $path,
                                'expiration' => $req->input("additional_fields.$expirationFieldName"),
                                'type' => $fieldType,
                            ];
                        } elseif ($req->filled("additional_fields.$expirationFieldName")) {
                            $structuredFields[$fieldName] = [
                                'label' => $field->label,
                                'value' => null,
                                'expiration' => $req->input("additional_fields.$expirationFieldName"),
                                'type' => $fieldType,
                            ];
                        }
                    } elseif (in_array($fieldType, ['file', 'image'])) {
                        if ($req->hasFile("additional_fields.$fieldName")) {
                            $path = FileHelper::uploadFile($req->file("additional_fields.$fieldName"), 'tasks/files');
                            $origenToDelete[] = $path;
                            $filesToDelete[] = $path;
                            $structuredFields[$fieldName] = [
                                'label' => $field->label,
                                'value' => $path,
                                'type' => $fieldType,
                            ];
                        }
                    } else {
                        if ($req->has("additional_fields.$fieldName")) {
                            $structuredFields[$fieldName] = [
                                'label' => $field->label,
                                'value' => $req->input("additional_fields.$fieldName"),
                                'type' => $fieldType,
                            ];
                        }
                    }
                }
                $task['additional_data'] = $structuredFields;
            }

            $pickup_point = [
                'type' => 'pickup',
                'sequence' => 1,
                'contact_name' => $req->pickup_name,
                'contact_phone' => $req->pickup_phone,
                'contact_emil' => $req->pickup_email,
                'address' => $req->pickup_address,
                'latitude' => $req->pickup_latitude,
                'longitude' => $req->pickup_longitude,
                'scheduled_time' => $req->pickup_before,
                'note' => $req->pickup_note,
            ];
            $delivery_point = [
                'type' => 'delivery',
                'sequence' => 1,
                'contact_name' => $req->delivery_name,
                'contact_phone' => $req->delivery_phone,
                'contact_emil' => $req->delivery_email,
                'address' => $req->delivery_address,
                'latitude' => $req->delivery_latitude,
                'longitude' => $req->delivery_longitude,
                'scheduled_time' => $req->delivery_before,
                'note' => $req->delivery_note,
            ];

            if ($req->hasFile('pickup_image')) {
                $pickup_point['image'] = (new FunctionsController())->convert($req->pickup_image, 'tasks/points');
            }

            if ($req->hasFile('delivery_image')) {
                $delivery_point['image'] = (new FunctionsController())->convert($req->delivery_image, 'tasks/points');
            }


            $number = $taskData['vehicles_quantity'] ?? 1;
            $task['pricing_history'] = $data;

            $tasks = collect()->times($number, function ($iteration) use ($task, $pickup_point, $delivery_point, $ad, $history) {
                $newAdditionalData = [];

                foreach ($task['additional_data'] as $key => $field) {
                    if (in_array($field['type'], ['file', 'image', 'file_expiration_date']) && !empty($field['value'])) {
                        $newFilePath = FileHelper::duplicateFile($field['value'], 'tasks/c/files');

                        $newAdditionalData[$key] = [
                            'label' => $field['label'],
                            'value' => $newFilePath,
                            'type' => $field['type'],
                        ];

                        if (isset($field['expiration'])) {
                            $newAdditionalData[$key]['expiration'] = $field['expiration'];
                        }
                    } else {
                        $newAdditionalData[$key] = $field;
                    }
                }

                // 🟢 استخدم نسخة جديدة من $task
                $taskCopy = $task;
                $taskCopy['additional_data'] = $newAdditionalData;

                $newTask = Task::create($taskCopy);
                $newTask->point()->create($pickup_point);
                $newTask->point()->create($delivery_point);
                $newTask->history()->createMany($history);

                if ($newTask->status === 'advertised') {
                    $newTask->ad()->create($ad);
                    $drivers = Driver::where([
                        ['status', '=', 'active'],
                        ['vehicle_size_id', '=', $newTask->vehicle_size_id],
                    ])
                        ->pluck('id');
                    app(\App\Services\NotificationService::class)->send(
                        'driver',
                        $drivers->toArray(), // IDs المستلمين (تحويل الـ Collection إلى مصفوفة)
                        '📢 إعلان مهمة جديدة', // العنوان
                        "هناك مهمة جديدة تناسب مركبتك (#{$newTask->id})، الرجاء الدخول ومراجعة التفاصيل.", // الرسالة
                        '/images/admin-icon.png',
                        '/images/banner.png',
                        "/tasks/{$newTask->id}",
                        'task_announcement' // نوع الإشعار
                    );
                }


                $notiMessages = [
                    'user' => [
                        'title' => 'إنشاء مهمة جديدة',
                        'msg' => "تم إنشاء مهمة جديدة رقم #{$newTask->id} بنجاح."
                    ],
                    'customer' => [
                        'title' => 'إنشاء مهمة جديدة',
                        'msg' => "تم إنشاء مهمة جديدة لحسابك رقم #{$newTask->id} بنجاح. من قبل الـ Adminstrator"
                    ],
                ];

                // قائمة المستلمين: [نوع => ID]
                $recipients = [
                    'user' => [
                        $newTask->user_id,
                        optional(
                            User::select('id')->where('email', config('app.admin_email', 'info@safedest.com'))->first()
                        )->id
                    ],
                    'customer' => [$newTask->customer_id],
                ];

                foreach ($recipients as $type => $ids) {
                    // نظّف المصفوفة من null
                    $ids = array_filter($ids);

                    if (!empty($ids) && isset($notiMessages[$type])) {
                        app(\App\Services\NotificationService::class)->send(
                            $type,
                            $ids, // هنا صارت كلها مصفوفة IDs صحيحة
                            $notiMessages[$type]['title'],
                            $notiMessages[$type]['msg'],
                            '/images/admin-icon.png',
                            '/images/banner.png',
                            "/tasks/{$newTask->id}",
                            'task_status'
                        );
                    }
                }


                return $newTask;
            });


            foreach ($origenToDelete ?? [] as $file) {
                FileHelper::deleteFileIfExists($file);
            }



            DB::commit();

            return response()->json([
                'status' => 1,
                'success' => "$number Tasks created successfully.",
            ]);
        } catch (Exception $ex) {
            DB::rollBack();

            foreach ($filesToDelete ?? [] as $file) {
                FileHelper::deleteFileIfExists($file);
            }

            if ($req->hasFile('pickup_image') && isset($pickup_point['image'])) {
                unlink($pickup_point['image']);
            }

            if ($req->hasFile('delivery_image') && isset($delivery_point['image'])) {
                unlink($delivery_point['image']);
            }

            return response()->json([
                'status' => 2,
                'error' => $ex->getMessage(),
            ]);
        }
    }




    public function edit($id)
    {
        $data = Task::with('pickup', 'delivery', 'ad')->findOrFail($id);
        $user = auth()->user();
        if (!$user || !$user->checkTask($data->id)) {
            return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
        }
        if ($data->closed) {
            return response()->json(['status' => 2, 'error' => 'This Task is already closed']);
        }
        if (!in_array($data->status, ['in_progress', 'advertised'])) {
            return response()->json([
                'status' => 2,
                'error' => __('This task cannot be modified in its current state'),
            ]);
        }

        $data->vehicle_type = $data->vehicle_size->vehicle_type_id;
        $data->vehicle = $data->vehicle_size->type->vehicle_id;
        $fields = Form_Field::where('form_template_id', $data->form_template_id)->get();

        $data->fields = $fields;

        return response()->json($data);
    }

    /**
     * Verify Password for Force Edit
     */
    public function verifyForceEditPassword(Request $req)
    {
        $req->validate([
            'password' => 'required|string',
            'task_id'  => 'required|exists:tasks,id',
        ]);

        $user = Auth::user();
        if (!$user || !Hash::check($req->password, $user->password)) {
            return response()->json([
                'status' => 0,
                'message' => __('كلمة المرور غير صحيحة، يرجى المحاولة مرة أخرى.')
            ], 422);
        }

        return response()->json([
            'status' => 1,
            'message' => __('تم التحقق بنجاح.')
        ]);
    }

    /**
     * Force Edit Task (Allowed for ANY status, even if assigned to driver or closed, EXCEPT cancelled or refunded).
     */
    public function forceEdit($id)
    {
        $data = Task::with(['pickup', 'delivery', 'ad', 'driver', 'vehicle_size.type.vehicle'])->findOrFail($id);
        $user = auth()->user();
        if (!$user || !$user->checkTask($data->id)) {
            return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
        }

        $normalizedStatus = strtolower(trim((string)$data->status));
        if ($normalizedStatus === 'in_progress') {
            return response()->json([
                'status' => 2,
                'error'  => __('لا يمكن استخدام التعديل الإجباري للمهام التي لا زالت في حالة قيد الانتظار (in_progress)، يرجى استخدام التعديل العادي.'),
            ]);
        }
        if (in_array($normalizedStatus, ['cancelled', 'cancel', 'canceled', 'refund', 'refunded']) || $data->refunded) {
            return response()->json([
                'status' => 2,
                'error'  => __('لا يمكن التعديل الإجباري على مهمة ملغاة أو مستردة (Cannot force update cancelled or refunded task)'),
            ]);
        }

        $data->vehicle_type = $data->vehicle_size->vehicle_type_id ?? null;
        $data->vehicle = $data->vehicle_size->type->vehicle_id ?? null;
        $data->vehicle_name = $data->vehicle_size->type->vehicle->name ?? '';
        $data->vehicle_type_name = $data->vehicle_size->type->name ?? '';
        $data->vehicle_size_name = $data->vehicle_size->name ?? '';

        $templateId = $data->form_template_id;
        if (!$templateId) {
            $defaultTpl = Settings::where('key', 'task_template')->first();
            $templateId = $defaultTpl ? $defaultTpl->value : null;
        }
        $fields = $templateId ? Form_Field::where('form_template_id', $templateId)->get() : collect([]);
        $data->fields = $fields;
        $data->is_force_update = true;

        return response()->json($data);
    }

    /**
     * Force Update Task
     * Modifies task details (pricing method, points, form fields, customer, dates, notes, broker)
     * WITHOUT modifying vehicle size to preserve driver assignment integrity.
     */
    public function forceUpdate(Request $req, TaskPricingService $pricingService)
    {
        $oldTask = Task::with(['pickup', 'delivery'])->findOrFail($req->id);
        $user = auth()->user();
        if (!$user || !$user->checkTask($oldTask->id)) {
            return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
        }

        $normalizedStatus = strtolower(trim((string)$oldTask->status));
        if ($normalizedStatus === 'in_progress') {
            return response()->json([
                'status' => 2,
                'error'  => __('لا يمكن استخدام التعديل الإجباري للمهام التي لا زالت في حالة قيد الانتظار (in_progress)، يرجى استخدام التعديل العادي.'),
            ]);
        }
        if (in_array($normalizedStatus, ['cancelled', 'cancel', 'canceled', 'refund', 'refunded']) || $oldTask->refunded) {
            return response()->json([
                'status' => 2,
                'error'  => __('لا يمكن التعديل الإجباري على مهمة ملغاة أو مستردة (Cannot force update cancelled or refunded task)'),
            ]);
        }

        // التحقق من الطلب
        $validation = $pricingService->validateRequest($req, "update");
        if (!$validation['status']) {
            return response()->json(['status' => 0, 'error' => $validation['errors']]);
        }

        // حساب السعر والتسعير
        try {
            $pricing = $pricingService->calculatePricing($req);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'error' => $e->getMessage()]);
        }

        if (!$pricing['status']) {
            return response()->json(['status' => 2, 'error' => $pricing['errors']]);
        }

        DB::beginTransaction();
        try {
            $userIp = IpHelper::getUserIpAddress();
            $data = $pricing['data'];
            $taskData = $pricing['task'];

            $oldTaskAttributes = $oldTask->getAttributes();
            $oldPickupAttributes = $oldTask->pickup ? $oldTask->pickup->getAttributes() : [];
            $oldDeliveryAttributes = $oldTask->delivery ? $oldTask->delivery->getAttributes() : [];

            // Task basic data update - KEEP vehicle_size_id unchanged, but update pricing_id & pricing_history
            $taskUpdateData = [
                'total_price'             => $data['total_price'] ?? $oldTask->total_price,
                'pricing_id'              => $taskData['pricing'] ?? $oldTask->pricing_id,
                'pricing_history'         => $data,
                'form_template_id'        => $req->template ?? $oldTask->form_template_id,
                'conditions'              => $req->conditions ?? $oldTask->conditions,
                'broker_id'               => $req->broker_id ?? $oldTask->broker_id,
                'broker_commission_type'  => $req->broker_commission_type ?? $oldTask->broker_commission_type,
                'broker_commission_value' => $req->broker_commission_value ?? $oldTask->broker_commission_value,
            ];

            if ($req->filled('manual_total_pricing')) {
                $taskUpdateData['total_price'] = $req->manual_total_pricing;
                $taskUpdateData['pricing_type'] = 'manual';
                $data['manual_pricing'] = $req->manual_total_pricing;
            }

            if (isset($data['service_commission']) && $data['service_commission'] !== '') {
                $taskUpdateData['commission_type'] = 'manual';
                $taskUpdateData['commission'] = $data['service_commission'];
                $data['manual_commission'] = $data['service_commission'];
            }

            if ($req->filled('manual_commission')) {
                $taskUpdateData['commission_type'] = 'manual';
                $taskUpdateData['commission'] = $req->manual_commission;
                $data['manual_commission'] = $req->manual_commission;
            }

            if ($req->filled('pricing_details')) {
                $taskUpdateData['pricing_details'] = $req->pricing_details ?? [];
            }

            if ($taskData['method'] == 0) {
                $taskUpdateData['total_price'] = 0;
                $taskUpdateData['pricing_type'] = 'manual';
                $taskUpdateData['status'] = 'advertised';

                $ad = [
                    'highest_price' => $req->max_price,
                    'lowest_price' => $req->min_price,
                    'description' => $req->note_price ?? '',
                    'included' => $req->included ?? false,
                    'service_commission_type' => (($data['service_commission_type'] ?? null) === 'percentage' ? 0 : 1),
                    'service_commission' => $data['service_tax_commission'] ?? 0,
                    'vat_commission' => $data['vat_commission'] ?? 0,
                ];

                $taskUpdateData['driver_id'] = null;
            }

            if ($req->filled('owner') && $req->owner === 'customer') {
                if (!Auth::user()->can('mange_customers')) {
                    $ownsCustomer = Auth::user()->customers()->where('id', $req->customer)->exists();
                    if (!$ownsCustomer) {
                        return response()->json([
                            'status' => 2,
                            'error'  => ['You do not have permission to modify task for this customer']
                        ]);
                    }
                }
                $taskUpdateData['customer_id'] = $req->customer;
                $taskUpdateData['owner'] = 'customer';
            } elseif ($req->filled('owner') && $req->owner === 'admin') {
                $taskUpdateData['customer_id'] = null;
                $taskUpdateData['owner'] = 'admin';
            }

            if ($req->filled('created_at')) {
                $taskUpdateData['created_at'] = $req->created_at;
            }

            // Structured form template fields
            $oldAdditionalData = $oldTask->additional_data ?? [];
            $structuredFields = [];

            if ($req->filled('template')) {
                $template = Form_Template::with('fields')->find($req->input('template'));
                if ($template) {
                    foreach ($template->fields as $field) {
                        $fieldName = $field->name;
                        $fieldType = $field->type;

                        if ($fieldType === 'file_expiration_date') {
                            $fileFieldName = $fieldName . '_file';
                            $expirationFieldName = $fieldName . '_expiration';

                            if ($req->hasFile("additional_fields.$fileFieldName")) {
                                if (isset($oldAdditionalData[$fieldName]['value'])) {
                                    FileHelper::deleteFileIfExists($oldAdditionalData[$fieldName]['value']);
                                }
                                $path = FileHelper::uploadFile($req->file("additional_fields.$fileFieldName"), 'tasks/files');
                                $structuredFields[$fieldName] = [
                                    'label'      => $field->label,
                                    'value'      => $path,
                                    'expiration' => $req->input("additional_fields.$expirationFieldName"),
                                    'type'       => $fieldType,
                                ];
                            } elseif (isset($oldAdditionalData[$fieldName])) {
                                $structuredFields[$fieldName] = $oldAdditionalData[$fieldName];
                                if ($req->filled("additional_fields.$expirationFieldName")) {
                                    $structuredFields[$fieldName]['expiration'] = $req->input("additional_fields.$expirationFieldName");
                                }
                            } else {
                                if ($req->filled("additional_fields.$expirationFieldName")) {
                                    $structuredFields[$fieldName] = [
                                        'label'      => $field->label,
                                        'value'      => null,
                                        'expiration' => $req->input("additional_fields.$expirationFieldName"),
                                        'type'       => $fieldType,
                                    ];
                                }
                            }
                        } elseif (in_array($fieldType, ['file', 'image'])) {
                            if ($req->hasFile("additional_fields.$fieldName")) {
                                if (isset($oldAdditionalData[$fieldName]['value'])) {
                                    FileHelper::deleteFileIfExists($oldAdditionalData[$fieldName]['value']);
                                }
                                $path = FileHelper::uploadFile($req->file("additional_fields.$fieldName"), 'tasks/files');
                                $structuredFields[$fieldName] = [
                                    'label' => $field->label,
                                    'value' => $path,
                                    'type'  => $fieldType,
                                ];
                            } elseif (isset($oldAdditionalData[$fieldName])) {
                                $structuredFields[$fieldName] = $oldAdditionalData[$fieldName];
                            }
                        } else {
                            if ($req->has("additional_fields.$fieldName")) {
                                $structuredFields[$fieldName] = [
                                    'label' => $field->label,
                                    'value' => $req->input("additional_fields.$fieldName"),
                                    'type'  => $fieldType,
                                ];
                            } elseif (isset($oldAdditionalData[$fieldName])) {
                                $structuredFields[$fieldName] = $oldAdditionalData[$fieldName];
                            }
                        }
                    }
                    $taskUpdateData['additional_data'] = $structuredFields;
                }
            }

            // Pickup point
            $pickup_point = [
                'type'           => 'pickup',
                'sequence'       => 1,
                'contact_name'   => $req->pickup_name,
                'contact_phone'  => $req->pickup_phone,
                'contact_emil'   => $req->pickup_email,
                'address'        => $req->pickup_address,
                'latitude'       => $req->pickup_latitude,
                'longitude'      => $req->pickup_longitude,
                'scheduled_time' => $req->pickup_before,
                'note'           => $req->pickup_note,
            ];
            if ($req->hasFile('pickup_image')) {
                if ($oldTask->pickup && $oldTask->pickup->image) {
                    FileHelper::deleteFileIfExists($oldTask->pickup->image);
                }
                $pickup_point['image'] = (new FunctionsController())->convert($req->pickup_image, 'tasks/points');
            }

            // Delivery point
            $delivery_point = [
                'type'           => 'delivery',
                'sequence'       => 1,
                'contact_name'   => $req->delivery_name,
                'contact_phone'  => $req->delivery_phone,
                'contact_emil'   => $req->delivery_email,
                'address'        => $req->delivery_address,
                'latitude'       => $req->delivery_latitude,
                'longitude'      => $req->delivery_longitude,
                'scheduled_time' => $req->delivery_before,
                'note'           => $req->delivery_note,
            ];
            if ($req->hasFile('delivery_image')) {
                if ($oldTask->delivery && $oldTask->delivery->image) {
                    FileHelper::deleteFileIfExists($oldTask->delivery->image);
                }
                $delivery_point['image'] = (new FunctionsController())->convert($req->delivery_image, 'tasks/points');
            }

            // Update Task model without triggering standard 'تحديث' activity log
            Task::withoutEvents(function () use ($oldTask, $taskUpdateData) {
                $oldTask->update($taskUpdateData);
            });

            if ($oldTask->pickup) {
                $oldTask->pickup->update($pickup_point);
            } else {
                $oldTask->points()->create($pickup_point);
            }

            if ($oldTask->delivery) {
                $oldTask->delivery->update($delivery_point);
            } else {
                $oldTask->points()->create($delivery_point);
            }

            // Record in Platform Activity Log with action 'تعديل إجباري'
            $oldValuesForLog = array_filter([
                'task_id'          => '#' . $oldTask->id,
                'conditions'       => $oldTaskAttributes['conditions'] ?? null,
                'owner'            => $oldTaskAttributes['owner'] ?? null,
                'customer_id'      => $oldTaskAttributes['customer_id'] ?? null,
                'broker_id'        => $oldTaskAttributes['broker_id'] ?? null,
                'pricing_method'   => $oldTask->pricing_history['pricing_method'] ?? null,
                'total_price'      => $oldTaskAttributes['total_price'] ?? null,
                'pickup_contact'   => $oldPickupAttributes['contact_name'] ?? null,
                'pickup_phone'     => $oldPickupAttributes['contact_phone'] ?? null,
                'pickup_address'   => $oldPickupAttributes['address'] ?? null,
                'delivery_contact' => $oldDeliveryAttributes['contact_name'] ?? null,
                'delivery_phone'   => $oldDeliveryAttributes['contact_phone'] ?? null,
                'delivery_address' => $oldDeliveryAttributes['address'] ?? null,
            ]);

            $newValuesForLog = array_filter([
                'task_id'          => '#' . $oldTask->id,
                'conditions'       => $taskUpdateData['conditions'] ?? null,
                'owner'            => $taskUpdateData['owner'] ?? null,
                'customer_id'      => $taskUpdateData['customer_id'] ?? null,
                'broker_id'        => $taskUpdateData['broker_id'] ?? null,
                'pricing_method'   => $data['pricing_method'] ?? null,
                'total_price'      => $taskUpdateData['total_price'] ?? null,
                'pickup_contact'   => $pickup_point['contact_name'] ?? null,
                'pickup_phone'     => $pickup_point['contact_phone'] ?? null,
                'pickup_address'   => $pickup_point['address'] ?? null,
                'delivery_contact' => $delivery_point['contact_name'] ?? null,
                'delivery_phone'   => $delivery_point['contact_phone'] ?? null,
                'delivery_address' => $delivery_point['address'] ?? null,
            ]);

            ActivityLog::create([
                'user_id'    => Auth::id(),
                'action'     => 'تعديل إجباري',
                'table_name' => 'tasks',
                'old_values' => $oldValuesForLog,
                'new_values' => $newValuesForLog,
                'ip_address' => $userIp,
            ]);

            // Record in TaskHistory
            $oldTask->history()->create([
                'action_type' => 'force_updated',
                'description' => 'التعديل الإجباري للمهمة بواسطة المسؤول: ' . Auth::user()->name,
                'ip'          => $userIp,
                'user_id'     => Auth::id(),
                'driver_id'   => $oldTask->driver_id,
            ]);

            DB::commit();

            // Notifications
            $notiMessages = [
                'user' => [
                    'title' => 'تعديل إجباري على المهمة',
                    'msg'   => "قام المسؤول (" . Auth::user()->name . ") بتحديث إجباري لبيانات المهمة رقم #{$oldTask->id}."
                ],
                'customer' => [
                    'title' => 'تحديث في تفاصيل المهمة',
                    'msg'   => "تم تعديل تفاصيل المهمة رقم #{$oldTask->id}."
                ],
                'driver' => [
                    'title' => 'تنبيه: تعديل تفاصيل المهمة المسندة إليك',
                    'msg'   => "تم تحديث بيانات المهمة رقم #{$oldTask->id}. يرجى مراجعة التفاصيل الجديدة."
                ],
            ];

            $recipients = [
                'user'     => $oldTask->user_id,
                'customer' => $oldTask->customer_id,
                'driver'   => $oldTask->driver_id,
            ];

            foreach ($recipients as $type => $recipientId) {
                if ($recipientId && isset($notiMessages[$type])) {
                    try {
                        app(\App\Services\NotificationService::class)->send(
                            $type,
                            [$recipientId],
                            $notiMessages[$type]['title'],
                            $notiMessages[$type]['msg'],
                            '/images/admin-icon.png',
                            '/images/banner.png',
                            "/tasks/{$oldTask->id}",
                            'task_update'
                        );
                    } catch (\Throwable $e) {
                        Log::error("Force update notification failed: " . $e->getMessage());
                    }
                }
            }

            return response()->json([
                'status'  => 1,
                'success' => __('تم التعديل الإجباري على المهمة بنجاح'),
                'task_id' => $oldTask->id
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 2,
                'error'  => $e->getMessage()
            ]);
        }
    }

    public function update(Request $req, TaskPricingService $pricingService)
    {

        $oldTask = Task::findOrFail($req->id);
        $user = auth()->user();
        if (!$user || !$user->checkTask($oldTask->id)) {
            return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
        }

        if ($oldTask->closed) {
            return response()->json(['status' => 2, 'error' => 'This Task is already closed']);
        }
        // ✳️ تحقق من صلاحية التعديل
        if (!in_array($oldTask->status, ['in_progress', 'advertised'])) {
            return response()->json([
                'status' => 2,
                'error' => __('This task cannot be modified in its current state'),
            ]);
        }

        // التحقق من الطلب
        $validation = $pricingService->validateRequest($req, "update");
        if (!$validation['status']) {
            return response()->json(['status' => 0, 'error' => $validation['errors']]);
        }

        // حساب السعر
        try {
            $pricing = $pricingService->calculatePricing($req);
        } catch (\Exception $e) {
            return response()->json(['status' => 0, 'error' => $e->getMessage()]);
        }

        if (!$pricing['status']) {
            return response()->json(['status' => 2, 'error' => $pricing['errors']]);
        }

        DB::beginTransaction();
        try {

            $userIp = IpHelper::getUserIpAddress();
            $data = $pricing['data'];
            $taskData = $pricing['task'];
            $ad = [];
            $history = [];

            if ($taskData['vehicles_quantity'] > 1) {
                DB::rollBack();
                return response()->json(['status' => 2, 'error' => 'You can not update Task with multiple vehicles']);
            }

            $task = [
                'total_price' => $data['total_price'] ?? 0,
                'form_template_id' => $req->template,
                'user_id' => Auth::id(),
                'pricing_id' => $taskData['pricing'],
                'pricing_history' => $data,
                'vehicle_size_id' => $taskData['vehicles'][0],
                'conditions' => $req->conditions,
                'broker_id' => $req->broker_id ?? null,
                'broker_commission_type' => $req->broker_commission_type ?? null,
                'broker_commission_value' => $req->broker_commission_value ?? null,
            ];

            if ($req->filled('owner') && $req->owner === 'customer') {
                if (!Auth::user()->can('mange_customers')) {
                    $ownsCustomer = Auth::user()->customers()->where('id', $req->customer)->exists();

                    if (!$ownsCustomer) {
                        return response()->json([
                            'status' => 2,
                            'error' => ['You do not have permission to create task for this customer']
                        ]);
                    }
                }
                $task['customer_id'] = $req->customer;
            }

            $history = [
                [
                    'action_type' => 'updated',
                    'description' => 'Task updated',
                    'ip' => $userIp,
                    'user_id' => Auth::user()->id
                ],
            ];

            if ($req->filled('manual_total_pricing')) {
                $task['total_price'] = $req->manual_total_pricing;
                $task['pricing_type'] = 'manual';
                $data['manual_pricing'] = $req->manual_total_pricing;
            }

            if ($req->filled('created_at')) {
                $task['created_at'] = $req->created_at;
            }


            if ($req->filled('task_driver')) {

                $task['driver_id'] = $req->task_driver;
                $driver = Driver::findOrFail($task['driver_id']); // توقف التنفيذ هنا إذا لم يوجد السائق
                // نحسب العمولة
                $task['commission'] = $driver->calculateCommission($task['total_price']);


                // تحديث الحالة وإضافة السجل في التاريخ
                $task['status'] = 'assign';
                $history[] = [
                    'action_type' => 'assigned',
                    'description' => 'Assign Task manual',
                    'ip' => $userIp,
                    'user_id' => Auth::id(),
                    'driver_id' => $req->task_driver
                ];
            }

            if (isset($data['service_commission']) && $data['service_commission'] !== '') {
                if ($taskData['method'] != 0 && $data['service_commission'] > $task['total_price']) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => __('Commission cannot be greater than total price')]);
                }
                $task['commission_type'] = 'manual';
                $task['commission'] = $data['service_commission'];
                $data['manual_commission'] = $data['service_commission'];
            }

            if ($req->filled('manual_commission')) {
                if ($taskData['method'] != 0 && $req->manual_commission > $task['total_price']) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => __('Commission cannot be greater than total price')]);
                }
                $task['commission_type'] = 'manual';
                $task['commission'] = $req->manual_commission;
                $data['manual_commission'] = $req->manual_commission;
            }


            if ($req->filled('pricing_details')) {
                $details = $req->pricing_details ?? [];
                $sumDetails = collect($req->input('pricing_details', []))
                    ->sum(function ($item) {
                        return is_numeric($item['amount'] ?? null) ? $item['amount'] : 0;
                    });
                if ($taskData['method'] != 0 && $sumDetails > $task['total_price']) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => __('Pricing details total cannot be greater than total price')]);
                }
                $task['pricing_details'] = $details;
            }




            if ($taskData['method'] == 0) {
                if (isset($taskData['vehicles_quantity']) && $taskData['vehicles_quantity'] > 1) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => 'You can create Task AD for just one task']);
                }
                if ($req->filled('task_driver')) {
                    DB::rollBack();
                    return response()->json(['status' => 2, 'error' => 'You can not assign driver to advertised Task']);
                }
                $task['total_price'] = 0;
                $task['pricing_type'] = 'manual';
                $task['status'] = 'advertised';

                $ad = [
                    'highest_price' => $req->max_price,
                    'lowest_price' => $req->min_price,
                    'description' => $req->note_price ?? '',
                    'included' => $req->included ?? false,
                    'service_commission_type' => (($data['service_commission_type'] ?? null) === 'percentage' ? 0 : 1),
                    'service_commission' => $data['service_tax_commission'] ?? 0,
                    'vat_commission' => $data['vat_commission'] ?? 0,
                ];


                $history[] = [
                    'action_type' => 'advertised',
                    'description' => 'set as Advertised',
                    'ip' => $userIp,
                    'user_id' => Auth::user()->id,
                ];

                $task['driver_id'] = null;
            }


            $oldAdditionalData = $oldTask->additional_data ?? [];
            $structuredFields = [];
            $filesToDelete = [];

            if ($req->filled('template')) {
                $template = Form_Template::with('fields')->find($req->input('template'));

                foreach ($template->fields as $field) {
                    $fieldName = $field->name;
                    $fieldType = $field->type;

                    if ($fieldType === 'file_expiration_date') {
                        $fileFieldName = $fieldName . '_file';
                        $expirationFieldName = $fieldName . '_expiration';

                        if ($req->hasFile("additional_fields.$fileFieldName")) {
                            // حذف الملف القديم إن وجد
                            if (isset($oldAdditionalData[$fieldName]['value'])) {
                                FileHelper::deleteFileIfExists($oldAdditionalData[$fieldName]['value']);
                            }

                            $path = FileHelper::uploadFile($req->file("additional_fields.$fileFieldName"), 'tasks/files');

                            $structuredFields[$fieldName] = [
                                'label' => $field->label,
                                'value' => $path,
                                'expiration' => $req->input("additional_fields.$expirationFieldName"),
                                'type' => $fieldType,
                            ];
                        } elseif (isset($oldAdditionalData[$fieldName])) {
                            // لم يتم رفع ملف جديد، نحافظ على الملف القديم مع تحديث تاريخ الانتهاء إذا تم تعديله
                            $structuredFields[$fieldName] = $oldAdditionalData[$fieldName];
                            if ($req->filled("additional_fields.$expirationFieldName")) {
                                $structuredFields[$fieldName]['expiration'] = $req->input("additional_fields.$expirationFieldName");
                            }
                        } else {
                            // لم يتم رفع ملف جديد ولا يوجد ملف قديم، لكن قد يكون هناك تاريخ انتهاء فقط
                            if ($req->filled("additional_fields.$expirationFieldName")) {
                                $structuredFields[$fieldName] = [
                                    'label' => $field->label,
                                    'value' => null,
                                    'expiration' => $req->input("additional_fields.$expirationFieldName"),
                                    'type' => $fieldType,
                                ];
                            }
                        }
                    } elseif (in_array($fieldType, ['file', 'image'])) {
                        if ($req->hasFile("additional_fields.$fieldName")) {
                            if (isset($oldAdditionalData[$fieldName]['value'])) {
                                FileHelper::deleteFileIfExists($oldAdditionalData[$fieldName]['value']);
                            }

                            $path = FileHelper::uploadFile($req->file("additional_fields.$fieldName"), 'tasks/files');

                            $structuredFields[$fieldName] = [
                                'label' => $field->label,
                                'value' => $path,
                                'type' => $fieldType,
                            ];
                        } elseif (isset($oldAdditionalData[$fieldName])) {
                            $structuredFields[$fieldName] = $oldAdditionalData[$fieldName];
                        }
                    } else {
                        if ($req->has("additional_fields.$fieldName")) {
                            $structuredFields[$fieldName] = [
                                'label' => $field->label,
                                'value' => $req->input("additional_fields.$fieldName"),
                                'type' => $fieldType,
                            ];
                        } elseif (isset($oldAdditionalData[$fieldName])) {
                            $structuredFields[$fieldName] = $oldAdditionalData[$fieldName];
                        }
                    }
                }

                $task['additional_data'] = $structuredFields;
            }


            $imageForDelete = [];
            // نقطة الالتقاط
            $pickup_point = [
                'type' => 'pickup',
                'sequence' => 1,
                'contact_name' => $req->pickup_name,
                'contact_phone' => $req->pickup_phone,
                'contact_emil' => $req->pickup_email,
                'address' => $req->pickup_address,
                'latitude' => $req->pickup_latitude,
                'longitude' => $req->pickup_longitude,
                'scheduled_time' => $req->pickup_before,
                'note' => $req->pickup_note,
            ];

            if ($req->hasFile('pickup_image')) {
                if ($oldTask->pickup->image) {
                    $imageForDelete[] = $oldTask->pickup->image;
                }
                $pickup_point['image'] = (new FunctionsController())->convert($req->pickup_image, 'tasks/points');
            }

            // نقطة التسليم
            $delivery_point = [
                'type' => 'delivery',
                'sequence' => 1,
                'contact_name' => $req->delivery_name,
                'contact_phone' => $req->delivery_phone,
                'contact_emil' => $req->delivery_email,
                'address' => $req->delivery_address,
                'latitude' => $req->delivery_latitude,
                'longitude' => $req->delivery_longitude,
                'scheduled_time' => $req->delivery_before,
                'note' => $req->delivery_note,
            ];

            if ($req->hasFile('delivery_image')) {
                if ($oldTask->delivery->image) {
                    $imageForDelete[] = $oldTask->delivery->image;
                }
                $delivery_point['image'] = (new FunctionsController())->convert($req->delivery_image, 'tasks/points');
            }
            $newTask = Task::findOrFail($req->id);
            $newTask->update($task);
            $newTask->pickup()->update($pickup_point);
            $newTask->delivery()->update($delivery_point);
            $newTask->history()->createMany($history);
            if ($newTask->status !== 'advertised' && $oldTask->status !== 'advertised') {
                $oldTask->ad()->delete();
            }
            if ($newTask->status === 'advertised') {
                if ($oldTask->has('ad')) {
                    $newTask->ad()->update($ad);
                } else {
                    $newTask->ad()->create($ad);
                }
            }
            DB::commit();

            // Auto-reject all pending claim requests if driver was assigned
            if ($req->filled('task_driver')) {
                TaskClaimRequest::rejectAllPending($newTask->id, 'تم رفض الطلب تلقائياً - تم إسناد المهمة يدوياً من قبل الإدارة', Auth::id());
            }

            // Notify everyone involved
            $notiMessages = [
                'user' => [
                    'title' => 'تعديل على المهمة',
                    'msg' => "قام المسؤول بتحديث بيانات المهمة رقم #{$newTask->id}."
                ],
                'customer' => [
                    'title' => 'تحديث في المهمة الخاصة بك',
                    'msg' => "تم تعديل بعض التفاصيل في المهمة رقم #{$newTask->id}."
                ],
                'driver' => [
                    'title' => 'تنبيه: تغيير في تفاصيل المهمة',
                    'msg' => "تم تحديث بيانات المهمة رقم #{$newTask->id} المسندة إليك. يرجى مراجعتها."
                ],
            ];

            $recipients = [
                'user' => $newTask->user_id,
                'customer' => $newTask->customer_id,
                'driver' => $newTask->driver_id,
            ];

            foreach ($recipients as $type => $id) {
                if ($id && isset($notiMessages[$type])) {
                    app(\App\Services\NotificationService::class)->send(
                        $type,
                        [$id],
                        $notiMessages[$type]['title'],
                        $notiMessages[$type]['msg'],
                        '/images/admin-icon.png',
                        '/images/banner.png',
                        "/tasks/{$newTask->id}",
                        'task_update'
                    );
                }
            }

            foreach ($imageForDelete ?? [] as $file) {
                if (file_exists($file)) {
                    unlink($file);
                }
                FileHelper::deleteFileIfExists($file);
            }

            return response()->json([
                'status' => 1,
                'success' => "Tasks Updated successfully.",
            ]);
        } catch (Exception $ex) {
            DB::rollBack();


            foreach ($filesToDelete ?? [] as $file) {
                FileHelper::deleteFileIfExists($file);
            }

            if ($req->hasFile('pickup_image') && isset($pickup_point['image'])) {
                unlink($pickup_point['image']);
            }

            if ($req->hasFile('delivery_image') && isset($delivery_point['image'])) {
                unlink($delivery_point['image']);
            }

            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }


    public function validateStep1(Request $req)
    {
        $rules = [
            'owner' => 'required|in:admin,customer',
            'customer' => 'required_if:owner,customer',
            'template' => 'required|exists:form_templates,id',
            'vehicles.*.vehicle' => 'required|exists:vehicles,id',
            'vehicles.*.vehicle_type' => 'required|exists:vehicle_types,id',
            'vehicles.*.vehicle_size' => 'required|exists:vehicle_sizes,id',
            'vehicles.*.quantity' => 'required|integer|min:1',
        ];

        if ($req->boolean('is_force_update')) {
            unset($rules['vehicles.*.vehicle'], $rules['vehicles.*.vehicle_type'], $rules['vehicles.*.vehicle_size'], $rules['vehicles.*.quantity']);
        }

        if ($req->filled('template')) {
            $fields = Form_Field::where('form_template_id', $req->template)->get();
            foreach ($fields as $field) {
                $fieldKey = 'additional_fields.' . $field->name;
                $rules[$fieldKey] = [];
                // لا نضع required للحقول المركبة هنا
                if (!$req->filled('id') && $field->required && !in_array($field->type, ['file_expiration_date', 'file_with_text'])) {
                    $rules[$fieldKey][] = 'required';
                }

                // إضافة قواعد بناءً على نوع الحقل
                switch ($field->type) {
                    case 'text':
                        $rules[$fieldKey][] = 'string';
                        break;

                    case 'number':
                        $rules[$fieldKey][] = 'numeric';
                        break;
                    case 'url':
                        $rules[$fieldKey][] = 'url';
                        break;
                    case 'date':
                        $rules[$fieldKey][] = 'date';
                        break;

                    case 'file':
                        $rules[$fieldKey][] = 'file';
                        $rules[$fieldKey][] = 'mimes:pdf,doc,docx,xls,xlsx,txt,csv,jpeg,png,jpg,webp,gif'; // أنواع موثوقة
                        $rules[$fieldKey][] = 'max:10240'; // 10MB
                        break;

                    case 'image':
                        $rules[$fieldKey][] = 'image';
                        $rules[$fieldKey][] = 'mimes:jpeg,png,jpg,webp,gif';
                        $rules[$fieldKey][] = 'max:5120'; // 5MB
                        break;

                    case 'file_expiration_date':
                        // إزالة القاعدة العامة للحقل الأساسي
                        unset($rules[$fieldKey]);

                        // قواعد الملف
                        $rules[$fieldKey . '_file'] = [];
                        $rules[$fieldKey . '_file'][] = 'file';
                        $rules[$fieldKey . '_file'][] = 'mimes:pdf,doc,docx,xls,xlsx,txt,csv,jpeg,png,jpg,webp,gif';
                        $rules[$fieldKey . '_file'][] = 'max:10240';

                        // قواعد تاريخ الانتهاء
                        $rules[$fieldKey . '_expiration'] = [];
                        $rules[$fieldKey . '_expiration'][] = 'nullable';
                        $rules[$fieldKey . '_expiration'][] = 'date';
                        $rules[$fieldKey . '_expiration'][] = 'after_or_equal:today';

                        // إذا الحقل مطلوب
                        if ($field->required) {
                            if (!$req->filled('id')) {
                                // عند الإنشاء: الملف مطلوب
                                $rules[$fieldKey . '_file'][] = 'required';
                                $rules[$fieldKey . '_expiration'][] = 'required';
                            } else {
                                // عند التحديث: إذا تم رفع ملف جديد، تاريخ الانتهاء مطلوب
                                if ($req->hasFile("additional_fields.{$field->name}_file")) {
                                    $rules[$fieldKey . '_expiration'][] = 'required';
                                }
                            }
                        }

                        // قاعدة مهمة: إذا تم رفع ملف، التاريخ مطلوب (حتى لو الحقل غير مطلوب)
                        if ($req->hasFile("additional_fields.{$field->name}_file")) {
                            $rules[$fieldKey . '_expiration'][] = 'required';
                        }

                        break;

                    case 'file_with_text':
                        // إزالة القاعدة العامة للحقل الأساسي
                        unset($rules[$fieldKey]);

                        // قواعد الملف
                        $rules[$fieldKey . '_file'] = [];
                        $rules[$fieldKey . '_file'][] = 'file';
                        $rules[$fieldKey . '_file'][] = 'mimes:pdf,doc,docx,xls,xlsx,txt,csv,jpeg,png,jpg,webp,gif';
                        $rules[$fieldKey . '_file'][] = 'max:10240';

                        // قواعد النص/الرقم
                        $rules[$fieldKey . '_text'] = [];
                        $rules[$fieldKey . '_text'][] = 'nullable';
                        $rules[$fieldKey . '_text'][] = 'string';
                        $rules[$fieldKey . '_text'][] = 'max:255';

                        // إذا الحقل مطلوب
                        if ($field->required) {
                            if (!$req->filled('id')) {
                                // عند الإنشاء: الملف مطلوب
                                $rules[$fieldKey . '_file'][] = 'required';
                                $rules[$fieldKey . '_text'][] = 'required';
                            } else {
                                // عند التحديث: إذا تم رفع ملف جديد، النص مطلوب
                                if ($req->hasFile("additional_fields.{$field->name}_file")) {
                                    $rules[$fieldKey . '_text'][] = 'required';
                                }
                            }
                        }

                        // قاعدة مهمة: إذا تم رفع ملف، النص مطلوب (حتى لو الحقل غير مطلوب)
                        if ($req->hasFile("additional_fields.{$field->name}_file")) {
                            $rules[$fieldKey . '_text'][] = 'required';
                        }

                        break;

                    default:
                        if (!$field->required) {
                            $rules[$fieldKey][] = 'nullable';
                        }
                        $rules[$fieldKey][] = 'string';
                        break;
                }
            }
        }

        // إنشاء رسائل خطأ مخصصة لحقول file_expiration_date
        $customMessages = [];
        if ($req->filled('template')) {
            $template = Form_Template::with('fields')->find($req->template);
            foreach ($template->fields as $field) {
                if ($field->type === 'file_expiration_date') {
                    $fieldKey = 'additional_fields.' . $field->name;
                    $customMessages = array_merge($customMessages, [
                        $fieldKey . '_file.required' => __('The :attribute file is required.', ['attribute' => $field->label]),
                        $fieldKey . '_file.file' => __('The :attribute must be a valid file.', ['attribute' => $field->label]),
                        $fieldKey . '_file.mimes' => __('The :attribute must be a file of type: pdf, doc, docx, xls, xlsx, txt, csv, jpeg, png, jpg, webp, gif.', ['attribute' => $field->label]),
                        $fieldKey . '_file.max' => __('The :attribute file size must not exceed 10MB.', ['attribute' => $field->label]),
                        $fieldKey . '_expiration.required' => __('The expiration date for :attribute is required.', ['attribute' => $field->label]),
                        $fieldKey . '_expiration.date' => __('The expiration date for :attribute must be a valid date.', ['attribute' => $field->label]),
                        $fieldKey . '_expiration.after_or_equal' => __('The expiration date for :attribute must be today or a future date.', ['attribute' => $field->label]),
                    ]);
                }

                if ($field->type === 'file_with_text') {
                    $fieldKey = 'additional_fields.' . $field->name;
                    $customMessages = array_merge($customMessages, [
                        $fieldKey . '_file.required' => __('The :attribute file is required.', ['attribute' => $field->label]),
                        $fieldKey . '_file.file' => __('The :attribute must be a valid file.', ['attribute' => $field->label]),
                        $fieldKey . '_file.mimes' => __('The :attribute must be a file of type: pdf, doc, docx, xls, xlsx, txt, csv, jpeg, png, jpg, webp, gif.', ['attribute' => $field->label]),
                        $fieldKey . '_file.max' => __('The :attribute file size must not exceed 10MB.', ['attribute' => $field->label]),
                        $fieldKey . '_text.required' => __('The text field for :attribute is required.', ['attribute' => $field->label]),
                        $fieldKey . '_text.string' => __('The text field for :attribute must be a valid text.', ['attribute' => $field->label]),
                        $fieldKey . '_text.max' => __('The text field for :attribute must not exceed 255 characters.', ['attribute' => $field->label]),
                    ]);
                }
            }
        }

        $validator = Validator::make($req->all(), $rules, $customMessages);

        if ($validator->fails()) {
            return response()->json([
                'status' => 0,
                'error' => $validator->errors()
            ]);
        }

        $sizes = collect($req->input('vehicles'))->pluck('vehicle_size')->unique()->filter()->values();

        if ($sizes->isEmpty() && ($req->filled('id') || $req->input('is_force_update') == '1')) {
            $existingTask = Task::find($req->id);
            if ($existingTask && $existingTask->vehicle_size_id) {
                $sizes = collect([$existingTask->vehicle_size_id]);
            }
        }

        if ($sizes->count() > 1) {
            return response()->json([
                'status' => 2,
                'error' => __('You cannot select more than one truck size in the same order')
            ]);
        }

        $pricingTemplates = Pricing_Template::availableForCustomer(
            $req->template,
            $req->customer ?? null,
            $sizes
        )->pluck('id');

        if ($pricingTemplates->count() < 1 && ($req->filled('id') || $req->input('is_force_update') == '1')) {
            $existingTask = Task::find($req->id);
            if ($existingTask && $existingTask->pricing_id) {
                $pricingTemplates = collect([$existingTask->pricing_id]);
            }
        }

        if ($pricingTemplates->count() < 1) {
            return response()->json([
                'status' => 2,
                'error' => __('There is no Pricing Role match with your selections')
            ]);
        }

        $methodIds = Pricing::whereIn('pricing_template_id', $pricingTemplates)->where('status', true)->pluck('pricing_method_id');

        $methods = Pricing_Method::whereIn('id', $methodIds)->get();

        if ($methods->count() < 1) {
            return response()->json([
                'status' => 2,
                'error' => __('Error to find Pricing Methods')
            ]);
        }

        foreach ($methods as $key) {
            if ($key->type === 'points') {

                $pricing = $key->pricing()->whereIn('pricing_template_id', $pricingTemplates)->with('parametars')->first(); // eager load parametars

                if ($pricing && $pricing->parametars->isNotEmpty()) {
                    $fromIds = $pricing->parametars->pluck('from_val')->unique();
                    $toIds = $pricing->parametars->pluck('to_val')->unique();
                    $allPointIds = $fromIds->merge($toIds)->unique();

                    $points = Point::whereIn('id', $allPointIds)->get()->keyBy('id'); // تحميل كل النقاط دفعة واحدة

                    $paramData = $pricing->parametars->map(function ($param) use ($points) {
                        return [
                            'from_point' => $points->get($param->from_val),
                            'to_point' => $points->get($param->to_val),
                            'price' => $param->price,
                            'param' => $param->id,
                        ];
                    });

                    $key->params = $paramData;
                }
            }
        }





        return response()->json([
            'status' => 1,
            'success' => __('Validation passed ✅'),
            'data' => $methods
        ]);
    }

    public function validateStep2(Request $request, TaskPricingService $pricingService)
    {
        // تحقق من صحة البيانات
        $validation = $pricingService->validateRequest($request);
        if (!$validation['status']) {
            return response()->json([
                'status' => 0,
                'error' => $validation['errors']
            ]);
        }

        // احسب السعر
        try {
            $pricing = $pricingService->calculatePricing($request);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 2,
                'error' => $e->getMessage()
            ]);
        }

        if (!$pricing['status']) {
            return response()->json([
                'status' => 2,
                'error' => $pricing['errors']
            ]);
        }

        // dd($pricing['data']);
        return response()->json([
            'status' => 1,
            'success' => __('Validation passed ✅'),
            'data' => $pricing['data']
        ]);
    }



    public function indexList()
    {
        $customers = Auth::user()->customers;
        if (Auth::user()->can('mange_customers')) {
            $customers = Customer::where('status', 'active')->get();
        }
        $vehicles = Vehicle::all();
        $templates = Form_Template::all();
        $teams = Teams::all();
        $task_template = Settings::where('key', 'task_template')->first();
        $task_from_template = Settings::where('key', 'task_from_port_template')->first();
        $task_to_template = Settings::where('key', 'task_to_port_template')->first();
        $brokers = User::where('status', 'active')->where('investor', 0)->get();

        return view('admin.tasks.list', compact('teams', 'brokers', 'customers', 'vehicles', 'templates', 'task_template', 'task_from_template', 'task_to_template'));
    }

    public function getListData(Request $request)
    {
        $columns = [
            1 => 'id',
            2 => 'customer_task_number',
            3 => 'order_id',
            4 => 'total_price',
            5 => 'team_id',
            6 => 'driver_id',
            7 => 'total_price', // driver_price is computed but we can sort by total_price
            8 => 'address',
            13 => 'created_at'
        ];

        $totalData = Task::count();
        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')] ?? 'id';
        $dir = $request->input('order.0.dir') ?? 'desc';

        $fromDate = $request->input('from_date');
        $toDate = $request->input('to_date');
        $owner = $request->input('owner');
        $team = $request->input('team');
        $driver = $request->input('driver');
        $search = $request->input('search.value'); // البحث من DataTables
        $statusFilter = $request->input('status_filter'); // فلتر الحالة

        $query = Task::with(['order', 'customer', 'user', 'driver.brokers', 'team', 'pickup', 'delivery', 'vehicle_size.type.vehicle', 'investor', 'brokers']);

        // ✅ فلترة بالتاريخ إذا كانت القيم موجودة
        try {
            if ($fromDate && $toDate && $fromDate !== 'undefined' && $toDate !== 'undefined') {
                $query->whereBetween('created_at', [
                    Carbon::parse($fromDate)->startOfDay(),
                    Carbon::parse($toDate)->endOfDay()
                ]);
            }
        } catch (\Exception $e) {
            Log::warning("Invalid date format in getListData: {$fromDate} - {$toDate}");
        }

        if ($owner === 'customer') {
            $query->whereNotNull('customer_id');
        } elseif ($owner === 'admin') {
            $query->whereNull('customer_id');
        }

        if ($team) {
            $query->whereHas('driver.team', function ($q) use ($team) {
                $q->where('id', $team);
            });
        }

        if ($driver) {
            $query->where('driver_id', $driver);
        }

        // 🔍 إضافة البحث
        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                    ->orWhere('customer_task_number', 'LIKE', "%{$search}%")
                    ->orWhere('gotech_task_number', 'LIKE', "%{$search}%")
                    ->orWhere('delivery_number', 'LIKE', "%{$search}%")
                    ->orWhereHas('order', function ($orderQuery) use ($search) {
                        $orderQuery->where('id', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('customer', function ($customerQuery) use ($search) {
                        $customerQuery->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('email', 'LIKE', "%{$search}%")
                            ->orWhere('phone', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('driver', function ($driverQuery) use ($search) {
                        $driverQuery->where('name', 'LIKE', "%{$search}%")
                            ->orWhere('email', 'LIKE', "%{$search}%")
                            ->orWhere('username', 'LIKE', "%{$search}%")
                            ->orWhereRaw('CAST(additional_data AS TEXT) LIKE ?', ["%{$search}%"]);
                    })
                    ->orWhereHas('pickup', function ($pickupQuery) use ($search) {
                        $pickupQuery->where('address', 'LIKE', "%{$search}%");
                    })
                    ->orWhereHas('delivery', function ($deliveryQuery) use ($search) {
                        $deliveryQuery->where('address', 'LIKE', "%{$search}%");
                    })
                ;
            });
        }

        // 🔍 فلتر الحالة
        if (!empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        // 🌐 فلتر تمويل Go-Tech
        $gotechFilter = $request->input('gotech_filter');
        if (!empty($gotechFilter)) {
            if ($gotechFilter === 'linked') {
                $query->whereNotNull('gotech_status');
            } elseif ($gotechFilter === 'pending') {
                $query->whereIn('gotech_status', ['available', 'pending_funding']);
            } elseif ($gotechFilter === 'funded') {
                $query->whereIn('gotech_status', ['funded', 'completed']);
            } elseif ($gotechFilter === 'not_linked') {
                $query->whereNull('gotech_status');
            }
        }

        $totalFiltered = $query->count();

        $tasks = $query
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->get();

        // جلب آخر إرسال ناجح لملف الفسح والتصريح لكل مهمة في الصفحة الحالية باستعلام واحد
        $taskIdsOnPage = $tasks->pluck('id')->all();
        $docLogsByTask = collect();
        if (!empty($taskIdsOnPage)) {
            $docLogsByTask = \App\Models\TaskDriverDocumentLog::whereIn('task_id', $taskIdsOnPage)
                ->where('status', 'sent')
                ->orderByDesc('id')
                ->get(['id', 'task_id', 'document_type', 'recipient_name', 'created_at'])
                ->groupBy('task_id');
        }

        $data = [];
        foreach ($tasks as $task) {
            $taskDocLogs = $docLogsByTask->get($task->id, collect());
            $lastClearance = $taskDocLogs->firstWhere('document_type', 'clearance');
            $lastPermit = $taskDocLogs->firstWhere('document_type', 'permit');
            $brokersCount = 0;
            if ($task->brokers && $task->brokers->count() > 0) {
                $brokersCount = $task->brokers->count();
            } elseif ($task->driver && $task->driver->brokers && $task->driver->brokers->count() > 0) {
                $brokersCount = $task->driver->brokers->filter(function ($b) use ($task) {
                    return empty($b->pivot->commission_start_date) || $task->created_at >= $b->pivot->commission_start_date;
                })->count();
            } elseif (!empty($task->broker_id)) {
                $brokersCount = 1;
            }

            $data[] = [
                'id' => $task->id,
                'brokers_count' => $brokersCount,
                'customer_task_number' => $task->customer_task_number,
                'order' => $task->order_id,
                'order_id' => $task->order_id,
                'price' => $task->total_price,
                'team' => $task->team->name ?? "-",
                'driver' => $task->driver ?? '-',
                'owner' => $task->owner ?? "-",
                'owner_info' => match ($task->owner) {
                    'admin' => $task->user->name ?? '-',
                    'customer' => $task->customer->name ?? '-',
                    default => '-',
                },
                'investor_name' => $task->investor ? $task->investor->name : null,
                'gotech_status' => $task->gotech_status,
                'gotech_task_number' => $task->gotech_task_number,
                'gotech_funding_amount' => $task->gotech_funding_amount,
                'address' => ($task->pickup->address ?? '-') . ' - To - ' . ($task->delivery->address ?? '-'),
                'pickup_address' => $task->pickup->address ?? '-',
                'delivery_address' => $task->delivery->address ?? '-',
                'start' => ($task->pickup && $task->pickup->scheduled_time)
                    ? Carbon::parse($task->pickup->scheduled_time)->format('Y-m-d H:i')
                    : "",
                'complete' => ($task->delivery && $task->delivery->scheduled_time)
                    ? Carbon::parse($task->delivery->scheduled_time)->format('Y-m-d H:i')
                    : "",
                'status' => $task->status,
                'driver_price' => $task->total_price - $task->commission,
                'closed' => $task->closed,
                'delivery' => $task->delivery_number ?? '',
                'payment' => $task->payment_status,
                'signature_status' => $task->signature_status,
                'signature_request_id' => $task->signature_request_id,
                'clearance_last_sent' => $lastClearance ? [
                    'recipient' => $lastClearance->recipient_name,
                    'date' => $lastClearance->created_at?->format('Y-m-d H:i'),
                ] : null,
                'permit_last_sent' => $lastPermit ? [
                    'recipient' => $lastPermit->recipient_name,
                    'date' => $lastPermit->created_at?->format('Y-m-d H:i'),
                ] : null,
                'created_at' => $task->created_at->format('Y-m-d H:i'),
                'vehicle_info' => $task->vehicle_size ? [
                    'truck_name' => $task->vehicle_size->type->vehicle->name ?? '-',
                    'type' => $task->vehicle_size->type->name ?? '-',
                    'size' => $task->vehicle_size->name ?? '-',
                ] : null,
            ];
        }


        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $totalData,
            'recordsFiltered' => $totalFiltered,
            'code' => 200,
            'data' => $data,
        ]);
    }

    public function paymentInfo($id)
    {
        try {
            $data = Task::with('investor')->findOrFail($id);
            if (in_array($data->status, ['in_progress', 'advertised'])) {
                return response()->json([
                    'status' => 2,
                    'error' => __('This task cannot be Payed in its current state'),
                ]);
            }
            if ($data->payment_status !== 'waiting') {
                // 1. Search in Transaction (Legacy/Manual)
                $transaction = Transaction::with('user')->where('reference_id', $data->id)->first();

                // 2. If not found, search in Payments (Unified: Wallet, HyperPay, Bank Transfer)
                if (!$transaction) {
                    $payment = Payments::where('task_id', $data->id)->latest()->first();
                    if ($payment) {
                        // Map Payments to Transaction-like object for the JS
                        $transaction = (object) [
                            'id' => $payment->id,
                            'reference_id' => $payment->task_id,
                            'amount' => $payment->amount,
                            'payment_type' => $payment->payment_method,
                            'status' => $payment->status,
                            'receipt_number' => $payment->receipt_number,
                            'receipt_image' => $payment->receipt_image,
                            'note' => $payment->description,
                            'created_at' => $payment->created_at->format('Y-m-d H:i:s'),
                            'user' => $payment->owner ? (object) ['name' => $payment->owner->name] : null,
                            'is_investor_payment' => $data->investor_id ? true : false,
                            'investor_name' => $data->investor->name ?? null
                        ];
                    }
                }

                if ($transaction) {
                    // Ensure investor info is added even for legacy transactions if task has it
                    if (!isset($transaction->is_investor_payment)) {
                        $transaction->is_investor_payment = $data->investor_id ? true : false;
                        $transaction->investor_name = $data->investor->name ?? null;
                    }

                    return response()->json([
                        'status' => 3,
                        'message' => __('This task has already make payment request and it is ' . $data->payment_status),
                        'data' => $transaction
                    ]);
                }

                // If still not found but status is not waiting, it might be a direct status change
                return response()->json([
                    'status' => 3,
                    'message' => __('This task payment status is ' . $data->payment_status),
                    'data' => (object) [
                        'id' => 'N/A',
                        'reference_id' => $data->id,
                        'amount' => $data->total_price,
                        'payment_type' => $data->payment_method ?? 'unknown',
                        'status' => $data->payment_status,
                        'note' => $data->payment_note ?? __('Detailed payment record not found'),
                        'created_at' => $data->updated_at->format('Y-m-d H:i:s'),
                        'user' => null,
                        'is_investor_payment' => $data->investor_id ? true : false,
                        'investor_name' => $data->investor->name ?? null
                    ]
                ]);
            }
            return response()->json($data);
        } catch (Exception $e) {
            return response()->json([
                'status' => 2,
                'error' => __('Task not found')
            ]);
        }
    }

    public function paymentRequestInfo($id)
    {
        try {
            $task = Task::with(['driver', 'customer', 'user', 'team.users.user', 'pickup', 'delivery'])
                ->findOrFail($id);

            // Calculate driver amount (total_price - commission)
            $driverAmount = $task->total_price - $task->commission;

            // Get owner name
            $ownerName = '';
            if ($task->customer_id) {
                $ownerName = $task->customer->name ?? 'Customer';
            } elseif ($task->user_id) {
                $ownerName = $task->user->name ?? 'Admin User';
            }

            // Get driver info with bank details
            $driverName = $task->driver->name ?? 'غير محدد';
            $driverPhone = $task->driver->name ? $task->driver->name . $task->driver->phone_code . $task->driver->phone : "";
            $driverBankName = $task->driver->bank_name ?? null;
            $driverAccountNumber = $task->driver->account_number ?? null;
            $driverIbanNumber = $task->driver->iban_number ?? null;

            // Check if driver belongs to a team
            $driverHasTeam = $task->team_id && $task->team && $task->team->users->isNotEmpty();

            // Get team leader info with bank details - get first user in team as team leader
            $teamLeaderName = '';
            $teamLeaderPhone = '';
            $teamLeaderBankName = null;
            $teamLeaderAccountNumber = null;
            $teamLeaderIbanNumber = null;

            if ($driverHasTeam) {
                $teamLeader = $task->team->users->first()->user;
                $teamLeaderName = $teamLeader->name ?? 'غير محدد';
                $teamLeaderPhone = $teamLeader->name ? $teamLeader->phone_code . $teamLeader->phone : "";
                $teamLeaderBankName = $teamLeader->bank_name ?? null;
                $teamLeaderAccountNumber = $teamLeader->account_number ?? null;
                $teamLeaderIbanNumber = $teamLeader->iban_number ?? null;
            }

            // Get addresses
            $pickupAddress = $task->pickup->address ?? 'غير محدد';
            $deliveryAddress = $task->delivery->address ?? 'غير محدد';

            return response()->json([
                'status' => 1,
                'task' => [
                    'id' => $task->id,
                    'total_price' => $task->total_price,
                    'commission' => $task->commission,
                    'driver_amount' => $driverAmount,
                    'owner_name' => $ownerName,
                    'driver_name' => $driverName,
                    'driver_phone' => $driverPhone,
                    'driver_bank_name' => $driverBankName,
                    'driver_account_number' => $driverAccountNumber,
                    'driver_iban_number' => $driverIbanNumber,
                    'driver_has_team' => $driverHasTeam,
                    'team_leader_name' => $teamLeaderName,
                    'team_leader_phone' => $teamLeaderPhone,
                    'team_leader_bank_name' => $teamLeaderBankName,
                    'team_leader_account_number' => $teamLeaderAccountNumber,
                    'team_leader_iban_number' => $teamLeaderIbanNumber,
                    'pickup_address' => $pickupAddress,
                    'delivery_address' => $deliveryAddress
                ]
            ]);
        } catch (Exception $e) {
            return response()->json([
                'status' => 0,
                'error' => __('Task not found')
            ]);
        }
    }


    public function confirmPayment($id)
    {
        DB::beginTransaction();
        try {
            $data = Task::findOrFail($id);
            $user = auth()->user();
            if (!$user || !$user->checkTask($data->id)) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
            }
            if (in_array($data->status, ['in_progress', 'advertised'])) {
                return response()->json([
                    'status' => 2,
                    'error' => __('This task cannot be Payed in its current state'),
                ]);
            }

            if ($data->payment_status === 'pending') {
                $transaction = Transaction::where('reference_id', $data->id)->first();
                if ($transaction) {
                    $transaction->update([
                        'status' => 'paid',
                        'user_check' => Auth::user()->id,
                        'user_ip' => IpHelper::getUserIpAddress(),
                        'checkout_at' => Carbon::now(),
                    ]);
                } else {
                    $payment = Payments::where('task_id', $data->id)->where('status', 'pending')->latest()->first();
                    if ($payment) {
                        $payment->update([
                            'status' => 'paid',
                            'completed_at' => Carbon::now(),
                            'processed_at' => Carbon::now(),
                        ]);
                    } else {
                        return response()->json([
                            'status' => 2,
                            'error' => __('Payment record not found')
                        ]);
                    }
                }

                $data->update([
                    'payment_status' => 'completed'
                ]);

                // التسوية للمستثمر إذا كانت المهمة ممولة
                app(\App\Services\InvestorPaymentService::class)->settleTaskInvestment($data);

                DB::commit();
                return response()->json([
                    'status' => 1,
                    'message' => __('Payment has been confirmed for task') . ' #' . $data->id,
                ]);
            }
            DB::rollBack();
            return response()->json([
                'status' => 2,
                'message' => __('You can not confirm payment for this task'),
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 2,
                'message' => __('Task not found')
            ]);
        }
    }

    public function cancelPayment($id)
    {
        DB::beginTransaction();
        try {
            $data = Task::findOrFail($id);
            $user = auth()->user();
            if (!$user || !$user->checkTask($data->id)) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
            }
            if (in_array($data->status, ['in_progress', 'advertised'])) {
                return response()->json([
                    'status' => 2,
                    'error' => __('This task cannot be Payed in its current state'),
                ]);
            }
            if (in_array($data->payment_status, ['pending', 'failed'])) {
                $transaction = Transaction::where('reference_id', $data->id)->first();
                if ($transaction) {
                    if ($transaction->receipt_image) {
                        FileHelper::deleteFileIfExists($transaction->receipt_image);
                    }
                    $transaction->delete();
                } else {
                    $payment = Payments::where('task_id', $data->id)->whereIn('status', ['pending', 'failed'])->latest()->first();
                    if ($payment) {
                        if ($payment->receipt_image) {
                            FileHelper::deleteFileIfExists($payment->receipt_image);
                        }
                        $payment->delete();
                    } else {
                        return response()->json([
                            'status' => 2,
                            'error' => __('Payment record not found')
                        ]);
                    }
                }

                $data->update([
                    'payment_status' => 'waiting'
                ]);

                DB::commit();
                return response()->json([
                    'status' => 1,
                    'message' => __('Payment has been canceled for task') . ' #' . $data->id,
                ]);
            }
            DB::rollBack();
            return response()->json([
                'status' => 2,
                'message' => __('You can not cancel payment for this task ' . $data->payment_status),
            ]);
        } catch (Exception $e) {
            DB::rollBack();
            return response()->json([
                'status' => 2,
                'message' => __('Task not found')
            ]);
        }
    }

    public function cancelPaidPayment($id)
    {
        DB::beginTransaction();
        try {
            $data = Task::findOrFail($id);
            $user = auth()->user();

            if (!$user || !$user->can('cancel_paid_tasks')) {
                return response()->json([
                    'status' => 2,
                    'type' => 'error',
                    'message' => __('You do not have permission to cancel completed payments')
                ]);
            }

            if ($data->closed) {
                if (request('password') !== 'osama@1998') {
                    return response()->json([
                        'status' => 3,
                        'type' => 'error',
                        'message' => __('Cannot cancel payment for a closed task. Please provide admin password.')
                    ]);
                }

                // If password matches, reopen the task
                $data->closed = false;
                $data->status = 'in_progress';
                $data->save();
            }

            $payment = Payments::where('task_id', $data->id)->latest()->first();
            $transaction = Transaction::where('reference_id', $data->id)->first();

            if (($payment && $payment->payment_method === 'wallet') || ($data->payment_method === 'wallet')) {
                $wt = \App\Models\Wallet_Transaction::where('task_id', $data->id)
                    ->where('transaction_type', 'debit')
                    ->first();
                if ($wt) {
                    $wt->delete();
                }
            }

            if ($payment) {
                if ($payment->receipt_image) {
                    FileHelper::deleteFileIfExists($payment->receipt_image);
                }
                $payment->delete();
            }

            if ($transaction) {
                if ($transaction->receipt_image) {
                    FileHelper::deleteFileIfExists($transaction->receipt_image);
                }
                $transaction->delete();
            }

            $data->update([
                'payment_status' => 'waiting',
                'payment_method' => 'cash',
                'payment_id' => null,
            ]);

            DB::commit();
            return response()->json([
                'status' => 1,
                'message' => __('Completed payment has been successfully cancelled and reversed')
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            Log::error('CancelPaidPayment Error: ' . $e->getMessage());
            return response()->json([
                'status' => 2,
                'message' => __('Error cancelling payment: ') . $e->getMessage()
            ]);
        }
    }

    public function showDetails($id)
    {
        $task = Task::with([
            'customer',
            'driver',
            'user',
            'investor',
            'pickup',
            'delivery',
            'points',
            'payments',
            'order',
            'formTemplate',
            'pricingTemplate',
            'vehicle_size',
            'history.user',
            'history.driver',
        ])->findOrFail($id);

        $customers = Auth::user()->customers;
        if (Auth::user()->can('mange_customers')) {
            $customers = Customer::where('status', 'active')->get();
        }
        $vehicles = Vehicle::all();
        $templates = Form_Template::all();
        $task_template = Settings::where('key', 'task_template')->first();
        $task_from_template = Settings::where('key', 'task_from_port_template')->first();
        $task_to_template = Settings::where('key', 'task_to_port_template')->first();
        $brokers = User::where('status', 'active')->where('investor', 0)->get();

        return view('admin.tasks.show', compact('task', 'customers', 'vehicles', 'templates', 'task_template', 'task_from_template', 'task_to_template', 'brokers'));
    }


    public function downloadTaskReport($id)
    {
        $task = Task::with(['customer', 'pickup', 'delivery', 'vehicle_size', 'order', 'user'])->findOrFail($id);

        $customerName = optional($task->customer)->name ?? optional($task->user)->name ?? 'user';
        $pickup = optional($task->pickup)->address ?? 'pickup';
        $delivery = optional($task->delivery)->address ?? 'delivery';

        // دالة مساعدة لتنظيف اسم الملف مع الحفاظ على الأحرف العربية
        $sanitize = function ($str) {
            $str = str_replace(' ', '_', $str);
            // إزالة الرموز غير المسموحة مع الحفاظ على الحروف (بما فيها العربية) والأرقام والشرطة السفلية
            $str = preg_replace('/[^\p{L}\p{N}_]+/u', '_', $str);
            // تقليل الشرطات المتكررة وحذف الشرطات من البداية والنهاية
            $str = trim(preg_replace('/_+/', '_', $str), '_');
            return mb_substr($str, 0, 30); // تحديد طول كل جزء بـ 30 حرف كحد أقصى
        };


        $file_name = sprintf(
            '%s_%s',
            $task->id,
            Str::slug($customerName, '_'),
            // Str::slug($pickup, '_'),
            // Str::slug($delivery, '_')
        );
        if ($task->driver) {
            $file_name .= "_{$task->driver->name}";
        }
        return $this->pdfService->generate('admin.tasks.report_pdf', [
            'task' => $task
        ], "{$file_name}.pdf");

    }

    /**
     * Print the custom shipping policy PDF for a specific customer.
     */
    public function printCustomPolicy($id)
    {
        $task = Task::with(['customer', 'pickup', 'delivery', 'vehicle_size', 'user', 'driver'])->findOrFail($id);

        if (!$task->customer || empty($task->customer->policy_file_name)) {
            \Illuminate\Support\Facades\Log::info('PrintCustomPolicy: No customer or policy file name', ['customer_id' => $task->customer_id ?? 'null', 'policy' => $task->customer?->policy_file_name]);
            return redirect()->back()->with('error', __('This task does not belong to a customer with a custom policy.'));
        }

        $viewName = str_replace(['.blade.php', '.blade', '.php'], '', $task->customer->policy_file_name);
        \Illuminate\Support\Facades\Log::info('PrintCustomPolicy: Checking view', ['original' => $task->customer->policy_file_name, 'sanitized' => $viewName]);

        // Ensure the view exists
        if (!View::exists($viewName)) {
            // Try with admin.tasks prefix if absolute path fails
            if (View::exists('admin.tasks.' . $viewName)) {
                $viewName = 'admin.tasks.' . $viewName;
            } else {
                \Illuminate\Support\Facades\Log::error('Custom policy view not found', ['viewName' => $viewName, 'prefixed' => 'admin.tasks.' . $viewName]);
                return redirect()->back()->with('error', __('Custom policy template not found.') . ' (' . $viewName . ')');
            }
        }

        $customerName = $task->customer->company_name ?? $task->customer->name ?? 'customer';
        $file_name = "Shipping_Policy_{$task->id}_" . Str::slug($customerName, '_') . ".pdf";

        $customerLogo = null;
        if ($task->customer && $task->customer->image) {
            $cleanPath = preg_replace('/^storage\//', '', $task->customer->image);
            $possiblePaths = [
                public_path('storage/' . $cleanPath),
                storage_path('app/public/' . $cleanPath),
                storage_path('app/' . $cleanPath),
            ];
            foreach ($possiblePaths as $path) {
                if (file_exists($path) && is_file($path)) {
                    $customerLogo = $path;
                    break;
                }
            }
        }

        return $this->pdfService->generate($viewName, [
            'task' => $task,
            'watermark_image' => $customerLogo
        ], $file_name);
    }




    public function destroy(Request $req)
    {
        $validator = Validator::make($req->all(), [
            'id' => 'required|exists:tasks,id',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 2,
                'error' => __('Invalid task ID')
            ]);
        }

        DB::beginTransaction();

        try {
            // جلب المهمة مع جميع العلاقات المرتبطة
            $task = Task::with([
                'payments',
                'points',
                'history',
                'ad',
                'customer.wallet.transactions',
                'driver.wallet.transactions'
            ])->findOrFail($req->id);

            // 🚫 فحص الحالات التي تمنع الحذف
            $deletionChecks = $this->validateTaskDeletion($task);
            if (!$deletionChecks['canDelete']) {
                DB::rollBack();
                return response()->json([
                    'status' => 2,
                    'error' => $deletionChecks['reason']
                ]);
            }

            // 📁 جمع جميع الملفات المرتبطة بالمهمة
            $filesToDelete = $this->collectTaskFiles($task);

            // 🗑️ حذف البيانات المرتبطة بالترتيب الصحيح
            $this->deleteRelatedData($task);

            // 🗑️ حذف المهمة نفسها
            $task->delete();

            DB::commit();

            // 🧹 حذف الملفات بعد نجاح العملية
            $this->deleteTaskFiles($filesToDelete);

            return response()->json([
                'status' => 1,
                'success' => __('Task deleted successfully')
            ]);
        } catch (Exception $ex) {
            DB::rollBack();
            return response()->json([
                'status' => 2,
                'error' => __('Error deleting task: ') . $ex->getMessage()
            ]);
        }
    }

    /**
     * التحقق من إمكانية حذف المهمة
     *
     * @param Task $task
     * @return array
     */
    private function validateTaskDeletion($task)
    {
        // 🚫 لا يمكن حذف المهام المكتملة
        if (in_array($task->status, ['completed', 'canceled'])) {
            return [
                'canDelete' => false,
                'reason' => __('Cannot delete completed or canceled tasks')
            ];
        }

        // 🚫 لا يمكن حذف المهام المدفوعة
        if (in_array($task->payment_status, ['completed', 'pending'])) {
            return [
                'canDelete' => false,
                'reason' => __('Cannot delete tasks with completed or pending payments')
            ];
        }

        // 🚫 لا يمكن حذف المهام التي لها معاملات محفظة
        $walletTransactions = \App\Models\Wallet_Transaction::where('task_id', $task->id)->count();
        if ($walletTransactions > 0) {
            return [
                'canDelete' => false,
                'reason' => __('Cannot delete tasks with wallet transactions')
            ];
        }

        // 🚫 لا يمكن حذف المهام التي لها معاملات دفع
        if ($task->payments && $task->payments->count() > 0) {
            return [
                'canDelete' => false,
                'reason' => __('Cannot delete tasks with payment records')
            ];
        }

        // 🚫 لا يمكن حذف المهام المغلقة
        if ($task->closed) {
            return [
                'canDelete' => false,
                'reason' => __('Cannot delete closed tasks')
            ];
        }

        // ✅ يمكن حذف المهام في الحالات المسموحة فقط
        $allowedStatuses = ['in_progress', 'advertised'];
        if (!in_array($task->status, $allowedStatuses)) {
            return [
                'canDelete' => false,
                'reason' => __('Can only delete tasks in progress or advertised status')
            ];
        }

        return [
            'canDelete' => true,
            'reason' => null
        ];
    }

    /**
     * جمع جميع الملفات المرتبطة بالمهمة
     *
     * @param Task $task
     * @return array
     */
    private function collectTaskFiles($task)
    {
        $filesToDelete = [];

        // 📁 ملفات من additional_data
        if ($task->additional_data && is_array($task->additional_data)) {
            foreach ($task->additional_data as $fieldName => $fieldData) {
                if (isset($fieldData['type']) && isset($fieldData['value'])) {
                    $fieldType = $fieldData['type'];
                    $fieldValue = $fieldData['value'];

                    // ملفات من الحقول المركبة والعادية
                    if (in_array($fieldType, ['file', 'image', 'file_expiration_date', 'file_with_text']) && !empty($fieldValue)) {
                        $filesToDelete[] = $fieldValue;
                    }
                }
            }
        }

        // 📁 ملفات من task history
        if ($task->history) {
            foreach ($task->history as $historyRecord) {
                if (!empty($historyRecord->file_path)) {
                    $filesToDelete[] = $historyRecord->file_path;
                }
            }
        }

        // 📁 ملفات من task points (images)
        if ($task->points) {
            foreach ($task->points as $point) {
                if (!empty($point->image)) {
                    $filesToDelete[] = $point->image;
                }
            }
        }

        // 📁 ملف delivery note
        if (!empty($task->delivery_note)) {
            $filesToDelete[] = $task->delivery_note;
        }

        return array_filter(array_unique($filesToDelete));
    }

    /**
     * حذف البيانات المرتبطة بالمهمة بالترتيب الصحيح
     *
     * @param Task $task
     * @return void
     */
    private function deleteRelatedData($task)
    {
        // 🗑️ حذف معاملات المحفظة المرتبطة بالمهمة (إذا لم تكن مكتملة)
        \App\Models\Wallet_Transaction::where('task_id', $task->id)
            ->where('status', 0) // فقط المعاملات غير المكتملة
            ->delete();

        // 🗑️ حذف العروض المرتبطة بإعلان المهمة
        if ($task->ad) {
            \App\Models\Task_Offire::where('task_ad_id', $task->ad->id)->delete();
            $task->ad->delete();
        }

        // 🗑️ حذف تاريخ المهمة
        $task->history()->delete();

        // 🗑️ حذف نقاط المهمة
        $task->points()->delete();

        // 🗑️ حذف المدفوعات المرتبطة (إذا كانت في حالة pending فقط)
        $task->payments()->where('status', 'pending')->delete();

        // 🗑️ حذف المعاملات المرتبطة بالمهمة من جدول transactions
        if ($task->customer) {
            $task->customer->transactions()
                ->where('reference_id', $task->id)
                ->where('type', 'delivery')
                ->where('status', '!=', 'completed')
                ->delete();
        }

        if ($task->driver) {
            $task->driver->transactions()
                ->where('reference_id', $task->id)
                ->where('type', 'delivery')
                ->where('status', '!=', 'completed')
                ->delete();
        }
    }

    /**
     * حذف الملفات المرتبطة بالمهمة
     *
     * @param array $filesToDelete
     * @return void
     */
    private function deleteTaskFiles($filesToDelete)
    {
        foreach ($filesToDelete as $filePath) {
            if (!empty($filePath)) {
                try {
                    // استخدام FileHelper للحذف الآمن
                    FileHelper::deleteFileIfExists($filePath);
                } catch (Exception $e) {
                    // تسجيل الخطأ ولكن لا نوقف العملية
                    Log::warning("Failed to delete file: {$filePath}. Error: " . $e->getMessage());
                }
            }
        }
    }


    public function closeTask(Request $req)
    {
        $validator = Validator::make($req->all(), [
            'id' => 'required|exists:tasks,id',
            'delivery_number' => 'nullable|string|max:255',
            'delivery_note' => 'required|array|min:1',
            'delivery_note.*' => [
                'required',
                function ($attribute, $value, $fail) {
                    if (!$value->isValid()) {
                        return $fail(__('The file :name is invalid or exceeds the upload limit. Please try again.', ['name' => $value->getClientOriginalName()]));
                    }
                    $allowed = ['jpeg', 'png', 'jpg', 'webp', 'pdf', 'doc', 'docx', 'txt', 'csv', 'xls', 'xlsx', 'heic', 'heif'];
                    $ext = strtolower($value->getClientOriginalExtension());
                    $guessedExt = strtolower($value->extension());
                    if (!in_array($ext, $allowed) && !in_array($guessedExt, $allowed)) {
                        $fail(__('The delivery note must be a file of type: jpeg, png, jpg, webp, pdf, doc, docx, txt, csv, xls, xlsx, heic, heif.'));
                    }
                },
                'max:10240'
            ],
        ], [
            'id.required' => __('Can not find the selected Task'),
            'id.exists' => __('Can not find the selected Task'),
            'delivery_number.string' => __('The delivery number must be a valid text.'),
            'delivery_number.max' => __('The delivery number may not be greater than 255 characters.'),
            'delivery_note.required' => __('The delivery note file is required.'),
            'delivery_note.array' => __('The delivery note must be an array of files.'),
            'delivery_note.*.max' => __('The delivery note file size must not exceed 10MB.'),
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'error' => $validator->errors()]);
        }

        DB::beginTransaction();
        $deliveryNotePaths = [];

        try {
            $task = Task::findOrFail($req->id);
            $user = auth()->user();

            if (!$user || !$user->checkTask($task->id)) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
            }

            if ($task->closed) {
                return response()->json([
                    'status' => 2,
                    'error' => __('This Task already closed'),
                ]);
            }

            if ($task->status !== 'completed') {
                return response()->json([
                    'status' => 2,
                    'error' => __('This task cannot be closed in its current state'),
                ]);
            }

            if ($task->payment_status !== 'paid') {
                return response()->json([
                    'status' => 2,
                    'error' => __('This transaction cannot be closed until the payment is completed.'),
                ]);
            }

            $driver = Driver::find($task->driver_id);
            if (!$driver) {
                return response()->json([
                    'status' => 2,
                    'error' => __('This Task cannot be closed due to a driver issue'),
                ]);
            }

            // حذف الملف القديم إذا كان موجوداً ولم يتم استخدام delivery_notes بعد
            if ($task->delivery_note && empty($task->delivery_notes)) {
                FileHelper::deleteFileIfExists($task->delivery_note);
            }

            // رفع الملفات المتعددة
            if ($req->hasFile('delivery_note')) {
                foreach ($req->file('delivery_note') as $file) {
                    $path = FileHelper::uploadFile($file, 'tasks/deliveryNotes');
                    if ($path) {
                        $deliveryNotePaths[] = $path;
                    }
                }
            }

            // إذا كان هناك ملفات قديمة مخزنة كـ JSON، قد نحتاج لدمجها ولكن بما أن هذه دالة إغلاق المهمة لأول مرة، فنكتفي بالجديد

            // تحديث المهمة مع أرقام وملفات مذكرات التوصيل
            $updateData = [
                'closed' => true,
                'delivery_notes' => !empty($deliveryNotePaths) ? json_encode($deliveryNotePaths) : null,
                // نحتفظ بأول ملف في الحقل القديم لضمان التوافق مع أي أنظمة أخرى تقرأ الحقل القديم
                'delivery_note' => !empty($deliveryNotePaths) ? $deliveryNotePaths[0] : null,
                'delivery_number' => $req->delivery_number
            ];

            $task->update($updateData);


            // Notify Team Users
            app(\App\Services\NotificationService::class)->notifyTeamUsers(
                $task,
                'إغلاق مهمة',
                "تم إغلاق المهمة رقم #{$task->id} بنجاح",
                "/tasks/{$task->id}"
            );

            Log::alert("تم ارسال الإشعارات ");

            $task->history()->create([
                'action_type' => 'closed',
                'description' => 'Task closed by admin' . ($req->delivery_number ? ' - Delivery Number: ' . $req->delivery_number : ''),
                'ip' => IpHelper::getUserIpAddress(),
                'user_id' => Auth::user()->id,
            ]);

            Log::alert("تم تخزين سجل الحالة");
            $wallet = $driver->wallet;
            if (!$wallet) {
                return response()->json([
                    'status' => 2,
                    'error' => __('This Task cannot be closed due to a wallet issue'),
                ]);
            }

            $data = [
                'amount' => $task->total_price - $task->commission,
                'description' => 'Delivery Amount for Task #' . $task->id . ($req->delivery_number ? ' - Delivery Number: ' . $req->delivery_number : ''),
                'transaction_type' => 'credit',
                'wallet_id' => $wallet->id,
                'maturity_time' => Carbon::now()->copy()->addDays(3),
                'task_id' => $task->id,
            ];

            Log::alert([
                'amount' => $task->total_price - $task->commission,
                'description' => 'Delivery Amount for Task #' . $task->id . ($req->delivery_number ? ' - Delivery Number: ' . $req->delivery_number : ''),
                'transaction_type' => 'credit',
                'wallet_id' => $wallet->id,
                'maturity_time' => Carbon::now()->copy()->addDays(3),
                'task_id' => $task->id,
            ]);
            if ($driver->team()->exists()) {
                $data['team_id'] = $driver->team->id;
            }

            Wallet_Transaction::create($data);
            Log::alert(
                [
                    'amount' => $task->total_price - $task->commission,
                    'description' => 'Delivery Amount for Task #' . $task->id . ($req->delivery_number ? ' - Delivery Number: ' . $req->delivery_number : '') . 'Driver: ' . $driver->name,
                    'transaction_type' => 'credit',

                ]
            );

            Log::alert('انشاء الحركة في المحفظة');
            if ($driver->team()->exists() && $driver->team) {
                $teamWallet = $driver->team->teamWallet ?: Team_Wallet::firstOrCreate(['team_id' => $driver->team->id]);
                if ($teamWallet) {
                    Team_Wallet_Transaction::create([
                        'amount' => $task->total_price - $task->commission,
                        'description' => 'Delivery Amount for Task #' . $task->id . ($req->delivery_number ? ' - Delivery Number: ' . $req->delivery_number : '') . 'Driver: ' . $driver->name,
                        'transaction_type' => 'credit',
                        'team_wallet_id' => $teamWallet->id,
                        'task_id' => $task->id,
                    ]);
                }
            }

            Log::alert('تم حفظ الحركة');
            // حساب وتوزيع العمولات على المستخدمين
            $this->calculateAndDistributeUserCommissions($task);

            // app(\App\Services\NotificationService::class)->send(
            //     'driver',
            //     $driver->id, // IDs المستلمين
            //     '📌 تم إقفال المهمة', // العنوان
            //     "تم إقفال المهمة رقم (#{$$task->id}). الرجاء مراجعة المهام الخاصة بك.", // الرسالة
            //     '/images/admin-icon.png',
            //     '/images/banner.png',
            //     "/tasks/{$$task->id}",
            //     'task_closed' // نوع الإشعار
            // );


            DB::commit();
            return response()->json(['status' => 1, 'success' => __('Task closed successfully')]);
        } catch (Exception $e) {
            DB::rollBack();
            // حذف الملفات في حالة حدوث خطأ
            if (!empty($deliveryNotePaths)) {
                foreach ($deliveryNotePaths as $path) {
                    FileHelper::deleteFileIfExists($path);
                }
            }
            return response()->json(['status' => 2, 'error' => $e->getMessage()]);
        }
    }

    public function refundTask(Request $req)
    {
        $validator = Validator::make($req->all(), [
            'id' => 'required|exists:tasks,id',
            'resone' => 'required|string|max:500',
        ], [
            'id.required' => __('Can not find the selected Task'),
            'id.exists' => __('Can not find the selected Task'),
            'resone.required' => __('The Refund resone is required'),
            'resone.string' => __('The Refund resone must be a valid text'),
            'resone.max' => __('The Refund resone may not be greater than 500 characters'),

        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'error' => $validator->errors()]);
        }

        DB::beginTransaction();
        try {
            $task = Task::findOrFail($req->id);
            if ($task->status === 'canceled' || !in_array($task->payment_status, ['completed', 'paid'])) {
                return response()->json(['status' => 2, 'error' => __('This Task cannot be refunded in its current state')]);
            }

            if ($task->ad) {
                if ($task->ad->offers) {
                    $task->ad->offers()->delete();
                }
                $task->ad()->delete();
            }

            // ── 1. محفظة العميل: تسجيل حركة إيداع عكسية (Credit) ───────────────────
            if ($task->customer_id) {
                $customerWallet = \App\Models\Wallet::where('customer_id', $task->customer_id)
                    ->where('user_type', 'customer')
                    ->first();

                if ($customerWallet) {
                    \App\Models\Wallet_Transaction::create([
                        'wallet_id' => $customerWallet->id,
                        'task_id' => $task->id,
                        'transaction_type' => 'credit',
                        'amount' => $task->total_price,
                        'description' => "إيداع عكسي: استرداد قيمة المهمة المستردة رقم #{$task->id}",
                        'user_id' => Auth::id(),
                        'status' => 1,
                        'maturity_time' => now()
                    ]);
                }
            }

            // ── 2. محفظة السائق: تسجيل حركة خصم عكسية (Debit) ─────────────────────
            if ($task->driver_id) {
                $driverWallet = $task->driver->wallet;
                if ($driverWallet) {
                    \App\Models\Wallet_Transaction::create([
                        'wallet_id' => $driverWallet->id,
                        'task_id' => $task->id,
                        'transaction_type' => 'debit',
                        'amount' => $task->total_price - $task->commission,
                        'description' => "خصم عكسي: إلغاء مستحقات التوصيل للمهمة المستردة رقم #{$task->id}",
                        'user_id' => Auth::id(),
                        'status' => 1,
                        'maturity_time' => now()
                    ]);
                }
            }

            // ── 3. محفظة الفريق: تسجيل حركة خصم عكسية (Debit) ─────────────────────
            if ($task->driver && $task->driver->team_id) {
                $teamWallet = $task->driver->team->teamWallet;
                if ($teamWallet) {
                    \App\Models\Team_Wallet_Transaction::create([
                        'team_wallet_id' => $teamWallet->id,
                        'task_id' => $task->id,
                        'transaction_type' => 'debit',
                        'amount' => $task->total_price - $task->commission,
                        'description' => "خصم عكسي: إلغاء مستحقات المهمة المستردة رقم #{$task->id} - السائق: {$task->driver->name}",
                        'status' => 1
                    ]);
                }
            }

            // ── 4. عمولات المستخدمين: تسجيل خصم عكسي لكل مستخدم (Debit) ─────────────
            $distributedCommissions = \App\Models\UserWalletTransaction::where('task_id', $task->id)
                ->where('transaction_type', 'credit')
                ->get();

            foreach ($distributedCommissions as $originalComm) {
                \App\Models\UserWalletTransaction::create([
                    'user_wallet_id' => $originalComm->user_wallet_id,
                    'task_id' => $task->id,
                    'transaction_type' => 'debit',
                    'amount' => $originalComm->amount,
                    'description' => "خصم عكسي: إلغاء عمولة المهمة المستردة رقم #{$task->id}",
                    'user_id' => Auth::id(),
                    'status' => true,
                    'maturity_time' => now()
                ]);
            }

            // ── 5. المستثمر: تسجيل عمليات خصم/إيداع عكسية للمحفظتين ──────────────
            $investorRefundData = null;
            if ($task->investor_id) {
                $investorWallet = \App\Models\InvestorWallet::where('user_id', $task->investor_id)->first();
                if ($investorWallet) {
                    // فحص هل تم إرجاع رأس المال للمستثمر مسبقاً (عند سداد العميل للمهمة)
                    $hasCapitalReturned = \App\Models\InvestorWalletTransaction::where('task_id', $task->id)
                        ->where('investor_wallet_id', $investorWallet->id)
                        ->where('transaction_type', 'credit')
                        ->exists();

                    if (!$hasCapitalReturned) {
                        // الحالة الأولى: العميل لم يسدد بعد والمهمة استردت
                        // يجب إرجاع رأس المال للمستثمر الآن من خلال إضافة حركة إيداع (Credit)
                        $newBalance = $investorWallet->balance + $task->total_price;
                        \App\Models\InvestorWalletTransaction::create([
                            'investor_wallet_id' => $investorWallet->id,
                            'task_id' => $task->id,
                            'transaction_type' => 'credit',
                            'source_type' => 'refund',
                            'amount' => $task->total_price,
                            'description' => "إيداع عكسي: استرداد رأس مال المهمة المستردة رقم #{$task->id}",
                            'performed_by' => Auth::id(),
                            'balance_after' => $newBalance
                        ]);

                        if ($investorWallet->user) {
                            $investorRefundData = [
                                'user' => $investorWallet->user,
                                'amount' => (float) $task->total_price,
                                'task_id' => $task->id,
                                'new_balance' => $newBalance,
                            ];
                        }
                    } else {
                        // الحالة الثانية: العميل كان قد سدد بالفعل ورأس المال رجع للمستثمر مسبقاً
                        // لا يتم عمل أي إجراء على محفظة الاستثمار (الرأس مال يظل مع المستثمر بأمان لأن التسوية تمت)
                        // ولا داعي لخصمه لأن استرداد العميل يتم تمويله محاسبياً من خصم السائق والمنصة.
                    }
                }

                // فك ارتباط المهمة بالمستثمر
                $task->investor_id = null;
            }

            $transaction = Transaction::where('reference_id', $task->id)->first();
            $transaction_receipt_image = null;
            if ($transaction) {
                if ($transaction->receipt_image) {
                    $transaction_receipt_image = $transaction->receipt_image;
                }
                $transaction->delete();
            }

            if ($task->payments) {
                $task->payments()->delete();
            }

            $notifications = [
                'user' => [
                    'title' => 'your task #' . $task->id . ' was refunded and canceld',
                    'msg' => "this task was refunded because of: " . $req->resone
                ],
                'customer' => [
                    'title' => 'your task #' . $task->id . ' was refunded and canceld',
                    'msg' => "this task was refunded because of: " . $req->resone
                ],
                'driver' => [
                    'title' => "Task #{$task->id} that was assigned to you was refunded and canceled",
                    'msg' => "This task was refunded because of: {$req->resone}"
                ],

            ];
            // قائمة المستلمين: [نوع => ID]
            $recipients = [
                'user' => $task->user_id,
                'customer' => $task->customer_id,
                'driver' => $task->driver_id,
            ];

            $deleviry_note = $task->deleviry_note;

            $task->update([
                'status' => 'refund',
                'closed' => false,
                'payment_status' => 'waiting',
                'driver_id' => null,
                'deleviry_note' => null,
                'delivery_number' => null,
                'investor_id' => null,
                'investor_payment_status' => 'none',
            ]);

            $task->history()->create([
                'action_type' => 'refund',
                'description' => 'The task was refunded by admin. Resone: ' . $req->resone,
                'ip' => IpHelper::getUserIpAddress(),
                'user_id' => Auth::user()->id,
            ]);

            if ($deleviry_note) {
                FileHelper::deleteFileIfExists($deleviry_note);
            }
            if ($transaction_receipt_image) {
                unlink($transaction_receipt_image);
            }

            foreach ($recipients as $type => $id) {
                if ($id && isset($notifications[$type])) {
                    $noti = $notifications[$type];

                    app(\App\Services\NotificationService::class)->send(
                        $type,
                        [$id], // IDs المستلمين
                        $noti['title'],
                        $noti['msg'],
                        '/images/admin-icon.png',
                        '/images/banner.png',
                        "/tasks/{$task->id}",
                        'refund_task' // نوع الإشعار
                    );
                }
            }


            DB::commit();

            // إرسال إشعار إرجاع رأس المال للمستثمر
            if (!empty($investorRefundData)) {
                app(\App\Services\InvestorNotificationService::class)->notifyRefund(
                    $investorRefundData['user'],
                    $investorRefundData['amount'],
                    $investorRefundData['task_id'],
                    $investorRefundData['new_balance'],
                    'إلغاء واسترداد المهمة'
                );
            }

            return response()->json(['status' => 1, 'success' => __('Task refunded successfully')]);
        } catch (Exception $e) {
            DB::rollBack();

            return response()->json(['status' => 2, 'error' => $e->getMessage()]);
        }

    }


    public function editBroker($id)
    {
        try {
            $data = Task::with('brokers')->select(['id', 'closed', 'status'])->findOrFail($id);
            $user = auth()->user();
            if (!$user || !$user->checkTask($data->id)) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
            }
            if ($data->closed) {
                return response()->json(['status' => 2, 'error' => __('This Task already closed. you can not update it')]);
            }

            return response()->json(['status' => 1, 'data' => $data]);
        } catch (\Exception $ex) {
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }

    public function updateBroker(Request $req)
    {
        $validator = Validator::make($req->all(), [
            'id' => 'required|exists:tasks,id',
            'brokers' => 'nullable|array',
            'brokers.*.broker_id' => 'required|exists:users,id',
            'brokers.*.commission_type' => 'required|in:percentage,fixed',
            'brokers.*.commission_value' => 'required|numeric|min:0'
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'error' => $validator->errors()->toArray()]);
        }

        DB::beginTransaction();
        try {
            $find = Task::findOrFail($req->id);
            $user = auth()->user();
            if (!$user || !$user->checkTask($find->id)) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
            }
            if ($find->closed) {
                return response()->json(['status' => 2, 'error' => __('This Task already closed. you can not update it')]);
            }

            $userIp = IpHelper::getUserIpAddress();
            $history = [
                [
                    'action_type' => 'updated',
                    'description' => 'Update Truck Broker',
                    'ip' => $userIp,
                    'user_id' => Auth::user()->id
                ]
            ];
            $find->history()->createMany($history);

            $syncData = [];
            if ($req->has('brokers') && is_array($req->brokers)) {
                foreach ($req->brokers as $broker) {
                    if (!empty($broker['broker_id'])) {
                        $syncData[$broker['broker_id']] = [
                            'commission_type' => $broker['commission_type'],
                            'commission_value' => $broker['commission_value']
                        ];
                    }
                }
            }
            $find->brokers()->sync($syncData);

            DB::commit();
            return response()->json(['status' => 1, 'success' => __('Broker updated successfully.')]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }

    public function getBrokersBreakdown($id)
    {
        try {
            $task = Task::with([
                'brokers.userWallet',
                'driver.brokers.userWallet',
                'driver.team',
                'customer',
                'ad',
                'broker.userWallet'
            ])->findOrFail($id);

            $user = auth()->user();
            if (!$user || !$user->can('view_task_commissions')) {
                return response()->json([
                    'status' => 2,
                    'error' => __('You do not have permission to view commissions')
                ], 403);
            }
            if (!$user->checkTask($task->id)) {
                return response()->json([
                    'status' => 2,
                    'error' => __('You do not have permission to view this record')
                ], 403);
            }

            $totalPrice = (float) $task->total_price;
            $taskCommission = (float) $task->commission;

            // Platform gross cut:
            $platformCut = 0;
            if ($task->ad) {
                if ($task->ad->service_commission_type == 1) {
                    $platformCut = (float) $task->ad->service_commission;
                } else {
                    $platformCut = ($totalPrice * (float) $task->ad->service_commission) / 100;
                }
            } else {
                $platformCut = $taskCommission;
            }

            // Driver price:
            $driverPrice = max(0, $totalPrice - $taskCommission);

            $brokersList = [];
            $totalBrokersShare = 0;

            if ($task->brokers->count() > 0) {
                foreach ($task->brokers as $b) {
                    $cType = $b->pivot->commission_type ?? 'percentage';
                    $cValue = (float) ($b->pivot->commission_value ?? 0);
                    $share = $cType === 'percentage' ? (($platformCut * $cValue) / 100) : $cValue;

                    $isPaid = false;
                    if ($b->userWallet) {
                        $isPaid = \App\Models\UserWalletTransaction::hasActiveCommissionForTask($b->userWallet->id, $task->id);
                    }

                    $totalBrokersShare += $share;
                    $brokersList[] = [
                        'id' => $b->id,
                        'name' => $b->name,
                        'phone' => $b->phone ?? '-',
                        'email' => $b->email ?? '-',
                        'source' => 'مباشر على المهمة',
                        'source_type' => 'direct',
                        'commission_type' => $cType,
                        'commission_value' => $cValue,
                        'commission_text' => $cType === 'percentage' ? "{$cValue}%" : number_format($cValue, 2) . ' ر.س',
                        'share' => round($share, 2),
                        'is_paid' => $isPaid,
                    ];
                }
            } elseif ($task->driver && $task->driver->brokers->count() > 0) {
                foreach ($task->driver->brokers as $b) {
                    if (!empty($b->pivot->commission_start_date) && $task->created_at < $b->pivot->commission_start_date) {
                        continue;
                    }
                    $cType = $b->pivot->commission_type ?? 'percentage';
                    $cValue = (float) ($b->pivot->commission_value ?? 0);
                    $share = $cType === 'percentage' ? (($platformCut * $cValue) / 100) : $cValue;

                    $isPaid = false;
                    if ($b->userWallet) {
                        $isPaid = \App\Models\UserWalletTransaction::hasActiveCommissionForTask($b->userWallet->id, $task->id);
                    }

                    $totalBrokersShare += $share;
                    $brokersList[] = [
                        'id' => $b->id,
                        'name' => $b->name,
                        'phone' => $b->phone ?? '-',
                        'email' => $b->email ?? '-',
                        'source' => 'مورث عن السائق (' . ($task->driver->name ?? '') . ')',
                        'source_type' => 'driver',
                        'commission_type' => $cType,
                        'commission_value' => $cValue,
                        'commission_text' => $cType === 'percentage' ? "{$cValue}%" : number_format($cValue, 2) . ' ر.س',
                        'share' => round($share, 2),
                        'is_paid' => $isPaid,
                    ];
                }
            } elseif (!empty($task->broker_id) && $task->broker) {
                $b = $task->broker;
                $cType = $task->broker_commission_type ?? 'percentage';
                $cValue = (float) ($task->broker_commission_value ?? 0);
                $share = $cType === 'percentage' ? (($platformCut * $cValue) / 100) : $cValue;

                $isPaid = false;
                if ($b->userWallet) {
                    $isPaid = \App\Models\UserWalletTransaction::hasActiveCommissionForTask($b->userWallet->id, $task->id);
                }

                $totalBrokersShare += $share;
                $brokersList[] = [
                    'id' => $b->id,
                    'name' => $b->name,
                    'phone' => $b->phone ?? '-',
                    'email' => $b->email ?? '-',
                    'source' => 'وسيط فردي مباشر',
                    'source_type' => 'legacy',
                    'commission_type' => $cType,
                    'commission_value' => $cValue,
                    'commission_text' => $cType === 'percentage' ? "{$cValue}%" : number_format($cValue, 2) . ' ر.س',
                    'share' => round($share, 2),
                    'is_paid' => $isPaid,
                ];
            }

            $platformRemaining = max(0, $platformCut - $totalBrokersShare);

            return response()->json([
                'status' => 1,
                'data' => [
                    'task_id'             => $task->id,
                    'status'              => $task->status,
                    'closed'              => (bool) $task->closed,
                    'total_price'         => round($totalPrice, 2),
                    'driver'              => [
                        'id'              => $task->driver->id ?? null,
                        'name'            => $task->driver->name ?? 'غير معين',
                        'phone'           => $task->driver->phone ?? '-',
                        'team'            => $task->team->name ?? ($task->driver->team->name ?? '-'),
                        'driver_price'    => round($driverPrice, 2),
                    ],
                    'platform_gross'      => round($platformCut, 2),
                    'total_brokers_share' => round($totalBrokersShare, 2),
                    'platform_remaining'  => round($platformRemaining, 2),
                    'brokers_count'       => count($brokersList),
                    'brokers'             => $brokersList,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json(['status' => 2, 'error' => $e->getMessage()]);
        }
    }

    public function editPricing($id)
    {
        try {
            $data = Task::select(['id', 'closed', 'payment_status', 'total_price', 'commission', 'pricing_details', 'status'])->findOrFail($id);
            $user = auth()->user();
            if (!$user || !$user->checkTask($data->id)) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
            }
            if ($data->closed) {
                return response()->json(['status' => 2, 'error' => __('This Task already closed. you can not update it')]);
            }

            $blockedStatuses = ['completed', 'canceled', 'refund'];
            if (in_array($data->status, $blockedStatuses)) {
                return response()->json(['status' => 2, 'error' => __('You cannot modify the pricing of this task as its status is') . ' ' . $data->status]);
            }

            return response()->json(['status' => 1, 'data' => $data]);
        } catch (Exception $ex) {
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }

    public function updatePricing(Request $req)
    {
        $validator = Validator::make($req->all(), [
            'price' => 'required|numeric|min:0',
            'driver_price' => 'required|numeric|lt:price|min:0',
            'pricing_details' => 'nullable|array',
            'pricing_details.*.label' => 'required_with:pricing_details.*.amount|string',
            'pricing_details.*.amount' => 'required_with:pricing_details.*.label|numeric'
        ]);

        if ($validator->fails()) {
            return response()->json(['status' => 0, 'error' => $validator->errors()->toArray()]);
        }

        DB::beginTransaction();
        try {
            $find = Task::findOrFail($req->id);
            $user = auth()->user();
            if (!$user || !$user->checkTask($find->id)) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
            }
            if ($find->closed) {
                return response()->json(['status' => 2, 'error' => __('This Task already closed. you can not update it')]);
            }

            $blockedStatuses = ['completed', 'canceled', 'refund'];
            if (in_array($find->status, $blockedStatuses)) {
                return response()->json(['status' => 2, 'error' => __('You cannot modify the pricing of this task as its status is') . ' ' . $find->status]);
            }

            $details = $req->pricing_details ?? [];
            $sumDetails = collect($req->input('pricing_details', []))
                ->sum(function ($item) {
                    return is_numeric($item['amount'] ?? null) ? $item['amount'] : 0;
                });
            if ($sumDetails > $req->price) {
                DB::rollBack();
                return response()->json(['status' => 2, 'error' => __('Pricing details total cannot be greater than total price')]);
            }

            $commission = $req->price - $req->driver_price;

            $userIp = IpHelper::getUserIpAddress();
            $history = [
                [
                    'action_type' => 'updated',
                    'description' => 'Update Task Pricing Manual',
                    'ip' => $userIp,
                    'user_id' => Auth::user()->id
                ]
            ];
            $find->history()->createMany($history);
            $done = $find->update([
                'total_price' => $req->price,
                'commission' => $commission,
                'pricing_details' => $details,
                'pricing_type' => 'manual',
                'commission_type' => 'manual'
            ]);

            if (!$done) {
                DB::rollBack();
                return response()->json(['status' => 2, 'error' => __('Error: can not Update the task pricing')]);
            }
            DB::commit();
            return response()->json(['status' => 1, 'success' => __('pricing Updated successfully')]);
        } catch (Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }


    public function taskTracking($id)
    {
        try {
            $task = Task::findOrFail($id);
            if ($task->closed) {
                return redirect()->back();
            }
            $pickup = [
                'lat' => $task->pickup->latitude,
                'lng' => $task->pickup->longitude,
            ];

            $dropoff = [
                'lat' => $task->delivery->latitude,
                'lng' => $task->delivery->longitude,
            ];

            $driver = null;
            if ($task->driver_id && $task->driver) {
                $driver = [
                    'lat' => $task->driver->altitude,
                    'lng' => $task->driver->longitude,
                ];
            }
            return view('admin.tasks.tracking', compact('task', 'pickup', 'dropoff', 'driver'));
        } catch (Exception $ex) {
            return redirect()->back();
        }
    }

    public function connectTeam(Request $req)
    {
        DB::beginTransaction();
        try {
            $task = Task::findOrFail($req->id);
            if ($task->team) {
                return response()->json(['status' => 2, 'error' => __('This task already connected to a team')]);
            }
            if (!$task->driver) {
                return response()->json(['status' => 2, 'error' => __('This task not assign to driver')]);
            }

            if ($task->driver->team_id) {
                $task->team_id = $task->driver->team_id;
                $task->save();
                if ($task->closed) {
                    $transaction = Wallet_Transaction::where('task_id', $task->id)->where('transaction_type', 'credit')->first();
                    if ($transaction) {
                        $teamWallet = $task->driver->team->teamWallet ?: Team_Wallet::firstOrCreate(['team_id' => $task->driver->team_id]);
                        if ($teamWallet) {
                            Team_Wallet_Transaction::create([
                                'amount' => $transaction->amount,
                                'description' => $transaction->description . ' Driver: ' . $task->driver->name,
                                'transaction_type' => 'credit',
                                'team_wallet_id' => $teamWallet->id,
                                'task_id' => $task->id
                            ]);
                        }
                    }
                    $transaction->team_id = $task->driver->team_id;
                    $transaction->save();
                }
                DB::commit();
                return response()->json(['status' => 1, 'success' => __('conected to team seccessfully')]);
            }

            return response()->json(['status' => 2, 'error' => __('the driver is not connected to a team ')]);
        } catch (Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }

    /**
     * Send email notifications for task assignment
     *
     * @param Task $task
     * @param Driver $driver
     * @return void
     */
    private function sendTaskAssignmentNotifications($task, $driver, $attachments = [])
    {
        try {
            // إعداد بيانات المهمة المشتركة
            $taskData = [
                'Task ID' => $task->id,
                'Task Type' => 'Delivery Task',
                'Pickup Address' => $task->pickup ? $task->pickup->address : 'Not specified',
                'Delivery Address' => $task->delivery ? $task->delivery->address : 'Not specified',
                'Price' => $task->total_price - $task->commission . ' SAR',
                'Vehicle Size' => $task->vehicle_size ? $task->vehicle_size->type->vehicle->name . ' - ' . $task->vehicle_size->type->name . ' - (' . $task->vehicle_size->name . ')' : 'Not specified',
                'Assignment Date' => now()->format('Y-m-d H:i'),
                'Status' => 'Assigned'
            ];

            // إرسال إشعار للسائق
            $this->sendDriverAssignmentNotification($driver, $task, $taskData, $attachments);
            $taskData['Price'] = $task->total_price . ' SAR';
            // إرسال إشعار لصاحب المهمة (Admin أو Customer)
            $this->sendTaskOwnerNotification($task, $driver, $taskData, $attachments);
        } catch (Exception $e) {
            // تسجيل الخطأ دون إيقاف العملية الأساسية
            Log::error('Failed to send task assignment notifications', [
                'task_id' => $task->id,
                'driver_id' => $driver->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Send assignment notification to driver
     *
     * @param Driver $driver
     * @param Task $task
     * @param array $taskData
     * @return void
     */
    private function sendDriverAssignmentNotification($driver, $task, $taskData, $attachments = [])
    {
        if (!$driver->email) {
            return;
        }

        $emailData = [
            'to' => $driver->email,
            'subject' => 'New Task Assigned to You - Task #' . $task->id,
            'template' => 'emails.task-assigned',
            'type' => 'task_assignment',
            'priority' => 'high',
            'user_name' => $driver->name,
            'action_url' => route('driver.task.show', $task->id),
            'action_text' => 'View Task Details',
            'additional_data' => array_merge($taskData, [
                'Driver Name' => $driver->name,
                'Driver Phone' => $driver->phone,
                'Instructions' => 'Please check the task details and contact the customer if needed.'
            ])
        ];

        dispatch(new SendEmailNotificationJob($emailData, $attachments));
    }

    /**
     * Send notification to task owner (Admin or Customer)
     *
     * @param Task $task
     * @param Driver $driver
     * @param array $taskData
     * @return void
     */
    private function sendTaskOwnerNotification($task, $driver, $taskData, $attachments = [])
    {
        $owner = null;
        $ownerEmail = null;
        $ownerName = null;
        $dashboardUrl = null;

        // تحديد صاحب المهمة
        if ($task->customer_id && $task->customer) {
            // المهمة تخص عميل
            $owner = $task->customer;
            $ownerEmail = $owner->email;
            $ownerName = $owner->name;
            $dashboardUrl = route('customer.tasks.show', $task->id);
        } elseif ($task->user_id && $task->user) {
            // المهمة تخص مدير
            $owner = $task->user;
            $ownerEmail = $owner->email;
            $ownerName = $owner->name;
            $dashboardUrl = route('task.show', $task->id);
        }

        if (!$ownerEmail) {
            return;
        }

        $emailData = [
            'to' => $ownerEmail,
            'subject' => 'Driver Assigned to Your Task #' . $task->id,
            'template' => 'emails.notification',
            'type' => 'task_assignment_owner',
            'priority' => 'normal',
            'user_name' => $ownerName,
            'content' => 'A driver has been assigned to your delivery task. The driver will contact you soon to coordinate the pickup and delivery.',
            'action_url' => $dashboardUrl,
            'action_text' => 'View Task Details',
            'additional_data' => array_merge($taskData, [
                'Assigned Driver' => $driver->name,
                'Driver Phone' => $driver->phone,
                'Driver Vehicle' => $driver->vehicle_size ? $driver->vehicle_size->name : 'Not specified',
                'Expected Contact' => 'The driver will contact you within 30 minutes',
                'Support Phone' => config('app.support_phone', 'Contact Support')
            ])
        ];

        dispatch(new SendEmailNotificationJob($emailData, $attachments));
    }

    /**
     * حساب وتوزيع العمولات على المستخدمين عند إغلاق المهمة
     */
    private function calculateAndDistributeUserCommissions($task)
    {
        try {
            // التحقق من وجود عميل للمهمة
            if (!$task->customer_id) {
                return;
            }

            // جلب العمولات النشطة للعميل
            $userCommissions = UserCommission::where('customer_id', $task->customer_id)
                ->where('status', true)
                ->with('user')
                ->get();

            if ($userCommissions->isEmpty()) {
                return;
            }

            // التحقق من وجود عمولة في المهمة
            if ($task->commission <= 0) {
                return;
            }

            $totalCalculatedCommissions = 0;
            $commissionsToDistribute = [];

            // حساب إجمالي العمولات المطلوبة
            foreach ($userCommissions as $userCommission) {
                $calculatedCommission = $userCommission->calculateCommission($task->commission);
                $totalCalculatedCommissions += $calculatedCommission;

                $commissionsToDistribute[] = [
                    'user_commission' => $userCommission,
                    'amount' => $calculatedCommission
                ];
            }

            // التحقق من أن إجمالي العمولات لا يتجاوز عمولة المهمة
            if ($totalCalculatedCommissions > $task->commission) {
                Log::warning("User commissions total ({$totalCalculatedCommissions}) exceeds task commission ({$task->commission}) for task #{$task->id}");
                return;
            }

            // توزيع العمولات على المستخدمين
            foreach ($commissionsToDistribute as $commissionData) {
                $userCommission = $commissionData['user_commission'];
                $amount = $commissionData['amount'];
                $user = $userCommission->user;

                if (!$user) {
                    continue;
                }

                // التحقق من تاريخ بدء احتساب العمولات للمستخدم
                if ($user->commission_start_date && $task->created_at->startOfDay() < \Carbon\Carbon::parse($user->commission_start_date)->startOfDay()) {
                    Log::info("Skipping commission for user #{$user->id} on task #{$task->id}. Task created before user's commission_start_date.");
                    continue;
                }

                // إنشاء أو جلب محفظة المستخدم
                $userWallet = $user->userWallet;
                if (!$userWallet) {
                    $userWalletController = new UserWalletsController();
                    $userWallet = $userWalletController->createWallet($user->id, true);
                }

                // ✅ التحقق من أن المستخدم لديه عمولة نشطة وسارية لهذه المهمة (مع مراعاة الخصومات العكسية عند إلغاء المهام)
                $alreadyReceived = UserWalletTransaction::hasActiveCommissionForTask($userWallet->id, $task->id);

                if ($alreadyReceived) {
                    Log::info("User #{$user->id} has already received active commission for task #{$task->id}, skipping...");
                    continue; // تجاوز المستخدم ولا تكرر العملية
                }

                // إضافة العمولة إلى محفظة المستخدم
                UserWalletTransaction::create([
                    'user_wallet_id' => $userWallet->id,
                    'amount' => $amount,
                    'description' => "Commission from Task: #{$task->id} - Customer: {$task->owner->name}",
                    'transaction_type' => 'credit',
                    'task_id' => $task->id,
                    'user_id' => Auth::user()->id,
                    'status' => true,
                    'maturity_time' => now(),
                ]);

                Log::info("Commission of {$amount} SAR added to user #{$user->id} wallet for task #{$task->id}");
            }

            Log::info("Successfully distributed {$totalCalculatedCommissions} SAR in commissions for task #{$task->id}");

        } catch (Exception $e) {
            Log::error("Error calculating user commissions for task #{$task->id}: " . $e->getMessage());
        }
    }

    /**
     * Duplicate a task with all related data and files
     */
    public function duplicateTask(Request $request)
    {
        try {
            DB::beginTransaction();


            // استرجاع المهمة الأصلية مع جميع العلاقات
            $originalTask = Task::with(['points', 'ad', 'b2bDetail'])->findOrFail($request->id);

            // التحقق إذا كانت المهمة B2B لإسناد المهمة لخدمة B2B المتخصصة
            if ($originalTask->pricing_type === 'b2b' || $originalTask->b2bDetail) {
                $b2bService = app(\App\Services\B2bTaskService::class);
                $newTask = $b2bService->duplicateTask($originalTask);

                if (!$request->has('duplicate_without_brokers') && $request->has('brokers') && is_array($request->brokers)) {
                    $brokerData = [];
                    foreach ($request->brokers as $broker) {
                        if (isset($broker['broker_id'])) {
                            $brokerData[$broker['broker_id']] = [
                                'commission_type' => $broker['commission_type'] ?? 'percentage',
                                'commission_value' => $broker['commission_value'] ?? 0,
                                'created_at' => now(),
                                'updated_at' => now(),
                            ];
                        }
                    }
                    if (!empty($brokerData)) {
                        $newTask->brokers()->attach($brokerData);
                    }
                }

                DB::commit();
                return response()->json([
                    'status' => 1,
                    'success' => __('Task duplicated successfully (B2B)'),
                    'task_id' => $newTask->id,
                    'original_task_id' => $originalTask->id
                ]);
            }

            // إنشاء مصفوفة البيانات الجديدة للمهمة
            $newTaskData = $originalTask->toArray();

            // إزالة الحقول التي لا نريد تكرارها
            unset(
                $newTaskData['id'],
                $newTaskData['created_at'],
                $newTaskData['updated_at'],
                $newTaskData['points'],
                $newTaskData['ad'],
                $newTaskData['owner'],        // appended attribute - not a DB column
                $newTaskData['b2b_detail'],   // relation - not a DB column
                $newTaskData['b2bDetail']     // relation camelCase variant
            );

            // تصفية الحقول لتبقى فقط تلك الموجودة في fillable
            $allowedColumns = (new Task)->getFillable();
            $newTaskData = array_intersect_key($newTaskData, array_flip($allowedColumns));

            // تعيين القيم الجديدة للحقول المطلوبة
            $newTaskData['driver_id'] = null;
            $newTaskData['team_id'] = null;
            $newTaskData['user_id'] = Auth::user()->id;
            $newTaskData['status'] = 'in_progress';
            $newTaskData['payment_status'] = 'waiting';
            $newTaskData['payment_paid'] = 'pending';
            $newTaskData['closed'] = false;
            $newTaskData['closed_at'] = null;
            $newTaskData['completed_at'] = null;
            $newTaskData['delivery_note'] = null;
            $newTaskData['delivery_number'] = null;
            $newTaskData['distribution_attempts'] = 0;
            $newTaskData['last_attempt_at'] = null;
            $newTaskData['pending_driver_id'] = null;
            $newTaskData['payment_pending_amount'] = null;

            // تصفير بيانات المستثمر (لضمان الدقة المحاسبية وعدم احتساب أرباح دون تمويل فعلي للمهمة الجديدة)
            // ملاحظة: investor_payment_status هو NOT NULL enum بقيمة افتراضية 'none'
            $newTaskData['investor_id'] = null;
            $newTaskData['investor_payment_status'] = 'none';

            // تصفير بيانات صفقات متعهد (أمن) لتبدأ كصفقة جديدة مستقلة
            $newTaskData['amnn_deal_number'] = null;
            $newTaskData['amnn_deal_id'] = null;
            $newTaskData['amnn_payment_url'] = null;
            $newTaskData['amnn_deal_status'] = null;
            $newTaskData['is_escrow'] = false;

            // معالجة additional_data وتكرار الملفات
            $newAdditionalData = [];
            if ($originalTask->additional_data && is_array($originalTask->additional_data)) {
                foreach ($originalTask->additional_data as $key => $field) {
                    if (in_array($field['type'], ['file', 'image', 'file_expiration_date', 'file_with_text']) && !empty($field['value'])) {
                        // تكرار الملف
                        $newFilePath = FileHelper::duplicateFile($field['value'], 'tasks/duplicated/files');

                        if ($newFilePath) {
                            $newAdditionalData[$key] = $field;
                            $newAdditionalData[$key]['value'] = $newFilePath;
                        } else {
                            // إذا فشل تكرار الملف، نحتفظ بالبيانات بدون الملف
                            $newAdditionalData[$key] = $field;
                            $newAdditionalData[$key]['value'] = null;
                        }
                    } else {
                        // نسخ البيانات العادية كما هي
                        $newAdditionalData[$key] = $field;
                    }
                }
            }
            $newTaskData['additional_data'] = $newAdditionalData;

            // إنشاء المهمة الجديدة
            $newTask = Task::create($newTaskData);

            if (!$newTask) {
                throw new Exception('Failed to create new task');
            }

            // تكرار نقاط المهمة (tasks_points) مع الصور
            if ($originalTask->points && $originalTask->points->count() > 0) {
                foreach ($originalTask->points as $point) {
                    $newPointData = $point->toArray();

                    // إزالة الحقول التي لا نريد تكرارها
                    unset($newPointData['id'], $newPointData['created_at'], $newPointData['updated_at']);

                    // تعيين معرف المهمة الجديدة
                    $newPointData['task_id'] = $newTask->id;

                    // تكرار الصورة إذا وجدت
                    if ($point->image) {
                        $newImagePath = FileHelper::duplicateFile($point->image, 'tasks/duplicated/points');
                        $newPointData['image'] = $newImagePath ?: null;
                    }

                    // إنشاء النقطة الجديدة
                    $newTask->points()->create($newPointData);
                }
            }

            // تكرار إعلان المهمة (tasks_ads) إذا وجد
            if ($originalTask->ad) {
                $newAdData = $originalTask->ad->toArray();

                // إزالة الحقول التي لا نريد تكرارها
                unset($newAdData['id'], $newAdData['created_at'], $newAdData['updated_at']);

                // تعيين القيم الجديدة
                $newAdData['task_id'] = $newTask->id;
                $newAdData['status'] = 'running';
                $newAdData['closed_at'] = null;

                // إنشاء الإعلان الجديد
                $newTask->ad()->create($newAdData);
            }

            if (!$request->has('duplicate_without_brokers') && $request->has('brokers') && is_array($request->brokers)) {
                $brokerData = [];
                foreach ($request->brokers as $broker) {
                    if (isset($broker['broker_id'])) {
                        $brokerData[$broker['broker_id']] = [
                            'commission_type' => $broker['commission_type'] ?? 'percentage',
                            'commission_value' => $broker['commission_value'] ?? 0,
                            'created_at' => now(),
                            'updated_at' => now(),
                        ];
                    }
                }
                if (!empty($brokerData)) {
                    $newTask->brokers()->attach($brokerData);
                }
            }

            // إنشاء سجل تاريخي جديد
            Task_History::create([
                'task_id' => $newTask->id,
                'action_type' => 'created',
                'description' => 'Task duplicated from Task #' . $originalTask->id . ' by ' . Auth::user()->name,
                'user_id' => Auth::user()->id,
                'driver_id' => null,
                'ip' => $request->ip()
            ]);

            DB::commit();

            Log::info("Task #{$originalTask->id} successfully duplicated to Task #{$newTask->id} by user " . Auth::user()->id);

            return response()->json([
                'status' => 1,
                'success' => __('Task duplicated successfully'),
                'task_id' => $newTask->id,
                'original_task_id' => $originalTask->id
            ]);

        } catch (Exception $e) {
            DB::rollBack();
            Log::error("Error duplicating task #{$request->id}: " . $e->getMessage());

            return response()->json([
                'status'  => 2,
                'error'   => __('Error duplicating task: ') . $e->getMessage()
            ]);
        }
    }

    public function fixTeamConnection($id)
    {
        $task = Task::find($id);
        if (!$task) {
            return response()->json([
                'status' => 2,
                'message' => __('Task Not found')
            ]);
        }
        if ($task->driver_id) {
            $task->team_id = $task->driver->team_id ?? null;
            $task->save();
        }
        return response()->json([
            'status' => 1,
            'message' => __('fix tream connection done')
        ]);
    }

    public function createFromInvoice(Request $request)
    {
        $invoice_id = $request->query('invoice_id');
        if (!$invoice_id) {
            return redirect()->route('tasks.index')->with('error', __('Invoice ID is required'));
        }

        $invoice = \App\Models\Sales_invoice::with(['details', 'customer'])->findOrFail($invoice_id);

        // Ensure invoice is paid
        if ($invoice->status !== 'paid') {
            return redirect()->route('sales.show', $invoice_id)->with('error', __('Invoice must be paid first'));
        }

        // Get product details (assuming single product or primary product for location)
        $detail = $invoice->details->first();
        if (!$detail || !$detail->product) {
            return redirect()->route('sales.show', $invoice_id)->with('error', __('Product details not found'));
        }
        $product = $detail->product;

        // Prepare data for view
        $customers = Customer::where('status', 'active')->get();
        $vehicles = Vehicle::all();
        $templates = Form_Template::all();

        // We need to pass the product location as pickup point
        $pickup_point = [
            'latitude' => $product->latitude,
            'longitude' => $product->longitude,
            'address' => $product->address
        ];

        return view('admin.tasks.create_from_invoice', compact('invoice', 'product', 'pickup_point', 'customers', 'vehicles', 'templates'));
    }
    public function downloadTaskInvoice($id)
    {
        try {
            $task = Task::with([
                'customer',
                'pickup',
                'delivery',
                'vehicle_size.type.vehicle'
            ])
                ->findOrFail($id);

            $invoice_number = 'INV-' . str_pad($task->id, 6, '0', STR_PAD_LEFT);
            $name = $task->customer
                ? $task->customer->name
                : optional($task->user)->name;

            $safeName = preg_replace('/[^A-Za-z0-9_\-]/', '_', $name ?? 'user');

            $file_name = "{$invoice_number}_{$safeName}";

            // Generate raw PDF content
            $pdfContent = $this->pdfService->generateRaw('admin.tasks.invoice_pdf', [
                'task' => $task,
                'invoice_number' => $invoice_number,
                'invoice_date' => now()
            ]);

            return response($pdfContent)
                ->header('Content-Type', 'application/pdf')
                ->header('Content-Disposition', "attachment; filename=\"{$file_name}.pdf\"")
                ->header('Content-Length', strlen($pdfContent));

        } catch (ModelNotFoundException $e) {
            if (request()->ajax()) {
                return response()->json(['error' => __('Task not found.')], 404);
            }
            return redirect()->back()->with('error', __('Task not found.'));
        } catch (Exception $e) {
            Log::error('downloadTaskInvoice Exception: ' . $e->getMessage());
            if (request()->ajax()) {
                return response()->json(['error' => __('Failed to generate invoice.')], 500);
            }

            return redirect()->back()->with('error', __('Failed to generate invoice.'));
        }
    }

    public function getOrderShareData($orderId)
    {
        try {
            $tasks = Task::where('order_id', $orderId)
                ->whereNull('driver_id') // استثناء المهام المرتبطة بسائق
                ->with(['pickup', 'delivery', 'vehicle_size.type.vehicle'])
                ->get();

            if ($tasks->isEmpty()) {
                return response()->json(['status' => 0, 'message' => 'لا توجد مهام غير مرتبطة بسائق في هذا الطلب']);
            }

            $consolidated = [];
            $totalOrderPrice = 0;

            foreach ($tasks as $task) {
                $totalOrderPrice += $task->total_price;

                // Create a unique key for grouping: vehicle, price, pickup, delivery
                $key = ($task->vehicle_size_id ?? '0') . '_' .
                    $task->total_price . '_' .
                    ($task->pickup->address ?? '') . '_' .
                    ($task->delivery->address ?? '');

                if (!isset($consolidated[$key])) {
                    $consolidated[$key] = [
                        'count' => 0,
                        'price' => $task->total_price,
                        'group_total' => 0,
                        'pickup' => $task->pickup->address ?? '-',
                        'delivery' => $task->delivery->address ?? '-',
                        'ids' => [],
                        'vehicle_info' => [
                            'truck_name' => $task->vehicle_size->type->vehicle->name ?? '-',
                            'type' => $task->vehicle_size->type->name ?? '-',
                            'size' => $task->vehicle_size->name ?? '-',
                        ]
                    ];
                }

                $consolidated[$key]['count']++;
                $consolidated[$key]['group_total'] += $task->total_price;
                $consolidated[$key]['ids'][] = $task->id;
            }

            return response()->json([
                'status' => 1,
                'order_id' => $orderId,
                'total_price' => $totalOrderPrice,
                'tasks' => array_values($consolidated)
            ]);

        } catch (\Exception $e) {
            Log::error('getOrderShareData Error: ' . $e->getMessage());
            return response()->json(['status' => 0, 'message' => 'حدث خطأ أثناء جلب بيانات الطلب']);
        }
    }

    public function getBulkShareData(\Illuminate\Http\Request $request)
    {
        try {
            $ids = $request->input('ids', []);
            if (empty($ids)) {
                return response()->json(['status' => 0, 'message' => 'لم يتم تحديد أي مهام']);
            }

            $tasks = Task::whereIn('id', $ids)
                ->whereNull('driver_id') // استثناء المهام المرتبطة بسائق
                ->with(['pickup', 'delivery', 'vehicle_size.type.vehicle'])
                ->get();

            if ($tasks->isEmpty()) {
                return response()->json(['status' => 0, 'message' => 'المهام المحددة غير موجودة أو مرتبطة بسائق مسبقاً']);
            }

            $consolidated = [];
            $totalPrice = 0;

            foreach ($tasks as $task) {
                $totalPrice += $task->total_price;

                // التجميع بناءً على (نوع المركبة، السعر، موقع الاستلام، موقع التسليم)
                $key = ($task->vehicle_size_id ?? '0') . '_' .
                    $task->total_price . '_' .
                    ($task->pickup->address ?? '') . '_' .
                    ($task->delivery->address ?? '');

                if (!isset($consolidated[$key])) {
                    $consolidated[$key] = [
                        'count' => 0,
                        'price' => $task->total_price,
                        'group_total' => 0,
                        'pickup' => $task->pickup->address ?? '-',
                        'delivery' => $task->delivery->address ?? '-',
                        'ids' => [],
                        'vehicle_info' => [
                            'truck_name' => $task->vehicle_size->type->vehicle->name ?? '-',
                            'type' => $task->vehicle_size->type->name ?? '-',
                            'size' => $task->vehicle_size->name ?? '-',
                        ]
                    ];
                }

                $consolidated[$key]['count']++;
                $consolidated[$key]['group_total'] += $task->total_price;
                $consolidated[$key]['ids'][] = $task->id;
            }

            return response()->json([
                'status' => 1,
                'total_price' => $totalPrice,
                'tasks' => array_values($consolidated)
            ]);

        } catch (\Exception $e) {
            Log::error('getBulkShareData Error: ' . $e->getMessage());
            return response()->json(['status' => 0, 'message' => 'حدث خطأ أثناء تجميع البيانات المحددة']);
        }
    }

    public function getInvestmentConflicts()
    {
        if (auth()->guard('web')->user()->email !== 'osama.samomy@gmail.com') {
            return response()->json(['status' => 0, 'message' => 'غير مصرح']);
        }

        $tasks = Task::whereNull('investor_id')
            ->where('investor_payment_status', 'paid')
            ->select('id', 'total_price', 'status', 'customer_id')
            ->with('customer:id,name')
            ->get();

        return response()->json([
            'status' => 1,
            'tasks' => $tasks
        ]);
    }

    public function fixInvestmentConflicts(Request $request)
    {
        if (auth()->guard('web')->user()->email !== 'osama.samomy@gmail.com') {
            return response()->json(['status' => 0, 'message' => 'غير مصرح']);
        }

        $password = $request->input('password');
        if ($password !== 'osama@1998') {
            return response()->json(['status' => 0, 'message' => 'كلمة المرور غير صحيحة']);
        }

        $taskId = $request->input('task_id');

        try {
            DB::beginTransaction();

            if ($taskId === 'all') {
                $affected = Task::whereNull('investor_id')
                    ->where('investor_payment_status', 'paid')
                    ->update(['investor_payment_status' => 'none']);
                $message = "تم إصلاح {$affected} مهمة بنجاح.";
            } else {
                $task = Task::findOrFail($taskId);
                if (is_null($task->investor_id) && $task->investor_payment_status === 'paid') {
                    $task->investor_payment_status = 'none';
                    $task->save();
                    $message = "تم إصلاح المهمة رقم {$taskId} بنجاح.";
                } else {
                    DB::rollBack();
                    return response()->json(['status' => 0, 'message' => 'هذه المهمة لا تحتوي على التعارض المطلوب']);
                }
            }

            DB::commit();
            return response()->json(['status' => 1, 'message' => $message]);

        } catch (\Exception $e) {
            DB::rollBack();
            Log::error('fixInvestmentConflicts Error: ' . $e->getMessage());
            return response()->json(['status' => 0, 'message' => 'حدث خطأ أثناء الإصلاح']);
        }
    }

    /**
     * Get eligible drivers for broadcasting a task via WhatsApp:
     * - Same vehicle size/type as task
     * - Status active / verified
     * - No active tasks currently (not in assign, started, in_progress, not closed)
     */
    public function getEligibleDriversForWhatsApp($id)
    {
        try {
            $task = Task::with([
                'vehicle_size.type.vehicle',
                'pickup',
                'delivery',
                'customer',
            ])->findOrFail($id);

            if (!$task->vehicle_size_id) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'لم يتم تحديد نوع وحجم المركبة لهذه المهمة. يرجى تعديل المهمة وتحديد المركبة أولاً.',
                ], 422);
            }

            // 1. Get IDs of busy drivers who currently have active tasks
            $busyDriverIds = Task::whereIn('status', [
                    'assign',
                    'started',
                    'in_progress',
                    'in pickup point',
                    'loading',
                    'in the way',
                    'in delivery point',
                    'unloading'
                ])
                ->where('closed', false)
                ->whereNotNull('driver_id')
                ->pluck('driver_id')
                ->unique()
                ->toArray();

            // 2. Fetch eligible drivers (prioritize online drivers first)
            $drivers = Driver::with(['team', 'vehicle_size.type.vehicle'])
                ->where('vehicle_size_id', $task->vehicle_size_id)
                ->whereIn('status', ['active', 'verified'])
                ->whereNotIn('id', $busyDriverIds)
                ->where(function ($q) {
                    $q->where(function($sq) {
                        $sq->whereNotNull('phone')->where('phone', '!=', '');
                    })->orWhere(function($sq) {
                        $sq->whereNotNull('whatsapp_number')->where('whatsapp_number', '!=', '');
                    });
                })
                ->orderByDesc('online')
                ->orderBy('name', 'asc')
                ->get();

            // Vehicle label: e.g. "سطحة مغلقة 11.6متر - Sataha Closed 11.6M"
            $vehicleSizeName = $task->vehicle_size->name ?? '';
            $vehicleTypeName = $task->vehicle_size->type->name ?? '';
            $truckName = $task->vehicle_size->type->vehicle->name ?? '';
            $vehicleLabel = trim("{$truckName} {$vehicleTypeName} {$vehicleSizeName}");
            if (empty($vehicleLabel)) {
                $vehicleLabel = $task->vehicle_size->name ?? 'مركبة نقل';
            }

            $fromLocation = $task->pickup->address ?? ($task->pickup->contact_name ?? 'الرياض');
            $toLocation = $task->delivery->address ?? ($task->delivery->contact_name ?? 'جدة');

            // Format driver items for frontend table
            $driverList = $drivers->map(function ($d) use ($vehicleLabel) {
                $rawPhone = !empty($d->whatsapp_number) ? $d->whatsapp_number : $d->phone;
                $phoneCode = !empty($d->whatsapp_country_code) ? $d->whatsapp_country_code : ($d->phone_code ?? '+966');

                $v = $d->vehicle_size;
                $vTruck = $v?->type?->vehicle?->name ?? '';
                $vType = $v?->type?->name ?? '';
                $vSize = $v?->name ?? '';
                $driverVehicle = trim("{$vTruck} {$vType} {$vSize}");
                if (empty($driverVehicle)) {
                    $driverVehicle = $v?->name ?? $vehicleLabel;
                }

                return [
                    'id'              => $d->id,
                    'name'            => $d->name,
                    'phone'           => $d->phone,
                    'phone_code'      => $d->phone_code,
                    'whatsapp'        => $rawPhone,
                    'full_phone'      => $phoneCode . ' ' . $rawPhone,
                    'team_id'         => $d->team_id,
                    'team'            => $d->team?->name ?? 'سائق فردي',
                    'vehicle_name'    => $driverVehicle,
                    'vehicle_size_id' => $d->vehicle_size_id,
                    'status'          => $d->status,
                    'online'          => (bool) $d->online,
                    'image'           => $d->image ? asset($d->image) : null,
                ];
            });

            // Template ID from settings
            $templateId = Settings::getValue('saei_task_broadcast_template_id');

            return response()->json([
                'status'         => 1,
                'task'           => [
                    'id'                   => $task->id,
                    'task_number'          => $task->customer_task_number ?: '#' . $task->id,
                    'customer_task_number' => $task->customer_task_number,
                    'total_price'          => $task->total_price,
                    'vehicle_label'        => $vehicleLabel,
                    'vehicle_info'         => $vehicleLabel,
                    'from'                 => $fromLocation,
                    'to'                   => $toLocation,
                    'status'               => $task->status,
                ],
                'template'       => [
                    'id_or_name'   => $templateId,
                    'is_configured'=> !empty($templateId),
                    'var_1'        => $vehicleLabel,
                    'var_2'        => $fromLocation,
                    'var_3'        => $toLocation,
                    'preview'      => [
                        'var1' => $vehicleLabel,
                        'var2' => $fromLocation,
                        'var3' => $toLocation,
                    ]
                ],
                'drivers'        => $driverList,
                'total_eligible' => $drivers->count(),
            ]);

        } catch (\Exception $e) {
            Log::error('getEligibleDriversForWhatsApp Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 0,
                'message' => 'حدث خطأ أثناء استخراج بيانات السائقين: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * Broadcast task WhatsApp notification to selected eligible drivers
     */
    public function broadcastTaskToDriversWhatsApp(Request $request, $id)
    {
        $maxBatchLimit = 100;

        $request->validate([
            'driver_ids'   => "nullable|array|max:{$maxBatchLimit}",
            'driver_ids.*' => 'integer|exists:drivers,id',
            'custom_phone' => 'nullable|string|max:30',
        ], [
            'driver_ids.max' => "لا يمكن إرسال الإشعار لأكثر من {$maxBatchLimit} سائق في الدفعة الواحدة حمايةً لحساب الواتساب. يرجى تقليص عدد السائقين المحددين.",
        ]);

        $driverIds = array_values(array_unique(array_map('intval', $request->input('driver_ids', []))));
        $customPhone = trim((string) $request->input('custom_phone', ''));

        if (empty($driverIds) && empty($customPhone)) {
            return response()->json([
                'status'  => 0,
                'message' => 'يرجى تحديد سائق واحد على الأقل أو إدخال رقم خاص لإرسال الإشعار إليه.',
            ], 422);
        }

        if (count($driverIds) > $maxBatchLimit) {
            return response()->json([
                'status'  => 0,
                'message' => "لا يمكن إرسال الإشعار لأكثر من {$maxBatchLimit} سائق في الدفعة الواحدة.",
            ], 422);
        }

        try {
            $task = Task::with([
                'vehicle_size.type.vehicle',
                'pickup',
                'delivery',
            ])->findOrFail($id);

            $templateIdOrName = Settings::getValue('saei_task_broadcast_template_id');
            if (empty($templateIdOrName)) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'لم يتم تحديد معرّف أو اسم القالب في صفحة الإعدادات (admin/settings). يرجى ضبطه أولاً.',
                ], 422);
            }

            // Prepare 3 variables:
            $vehicleSizeName = $task->vehicle_size->name ?? '';
            $vehicleTypeName = $task->vehicle_size->type->name ?? '';
            $truckName = $task->vehicle_size->type->vehicle->name ?? '';
            $varVehicle = trim("{$truckName} {$vehicleTypeName} {$vehicleSizeName}");
            if (empty($varVehicle)) {
                $varVehicle = $task->vehicle_size->name ?? 'مركبة نقل';
            }

            $varFrom = $task->pickup->address ?? ($task->pickup->contact_name ?? 'الرياض');
            $varTo = $task->delivery->address ?? ($task->delivery->contact_name ?? 'جدة');

            $variables = [$varVehicle, $varFrom, $varTo];

            $drivers = !empty($driverIds) ? Driver::whereIn('id', $driverIds)->get() : collect([]);

            /** @var \App\Services\Interfaces\WhatsAppServiceInterface $whatsapp */
            $whatsapp = app(\App\Services\Interfaces\WhatsAppServiceInterface::class);

            $successCount = 0;
            $failedCount = 0;
            $skippedDuplicateCount = 0;
            $sentNormalizedPhones = [];
            $errors = [];

            // 1. Send to selected drivers (with phone deduplication)
            foreach ($drivers as $driver) {
                // Determine recipient phone
                $phone = !empty($driver->whatsapp_number) ? $driver->whatsapp_number : $driver->phone;
                if (empty($phone)) {
                    $failedCount++;
                    continue;
                }

                $phoneCode = !empty($driver->whatsapp_country_code) ? $driver->whatsapp_country_code : ($driver->phone_code ?? '+966');
                // Format full phone with country code if needed
                $phoneFormatted = trim((string) $phone);
                if (!str_starts_with($phoneFormatted, '+')) {
                    $cleanCode = ltrim((string) $phoneCode, '+');
                    $cleanPhone = ltrim($phoneFormatted, '0');
                    $phoneFormatted = '+' . $cleanCode . $cleanPhone;
                }

                $normalizedKey = preg_replace('/[^0-9]/', '', $phoneFormatted);
                if (isset($sentNormalizedPhones[$normalizedKey])) {
                    $skippedDuplicateCount++;
                    continue;
                }
                $sentNormalizedPhones[$normalizedKey] = true;

                try {
                    $res = $whatsapp->sendTemplateMessage(
                        $phoneFormatted,
                        $templateIdOrName,
                        $variables,
                        'ar'
                    );

                    if (is_array($res) && ($res['success'] ?? false)) {
                        $successCount++;
                    } else {
                        $failedCount++;
                        $errMsg = is_array($res) ? ($res['message'] ?? 'فشل غير محدد') : 'فشل الإرسال';
                        $errors[] = "السائق ({$driver->name}): {$errMsg}";
                    }
                } catch (\Throwable $e) {
                    $failedCount++;
                    $errors[] = "السائق ({$driver->name}): " . $e->getMessage();
                }
            }

            // 2. Send to custom phone if provided (skip if already sent to same phone)
            if (!empty($customPhone)) {
                $customNormalized = \App\Models\WhatsappConversation::normalizePhone($customPhone);
                if (isset($sentNormalizedPhones[$customNormalized])) {
                    $skippedDuplicateCount++;
                } else {
                    $sentNormalizedPhones[$customNormalized] = true;
                    try {
                        $res = $whatsapp->sendTemplateMessage(
                            $customPhone,
                            $templateIdOrName,
                            $variables,
                            'ar'
                        );

                        if (is_array($res) && ($res['success'] ?? false)) {
                            $successCount++;
                        } else {
                            $failedCount++;
                            $errMsg = is_array($res) ? ($res['message'] ?? 'فشل غير محدد') : 'فشل الإرسال';
                            $errors[] = "الرقم الخاص ({$customPhone}): {$errMsg}";
                        }
                    } catch (\Throwable $e) {
                        $failedCount++;
                        $errors[] = "الرقم الخاص ({$customPhone}): " . $e->getMessage();
                    }
                }
            }

            // Log activity in task history
            try {
                $targetDetails = [];
                if (!empty($driverIds)) {
                    $targetDetails[] = count($driverIds) . ' سائق';
                }
                if (!empty($customPhone)) {
                    $targetDetails[] = "رقم خاص ({$customPhone})";
                }
                $targetsStr = implode(' + ', $targetDetails);

                $task->history()->create([
                    'action_type' => 'whatsapp_broadcast',
                    'description' => "تم إرسال إشعار المهمة عبر واتساب إلى [{$targetsStr}]. (نجاح: {$successCount}، فشل: {$failedCount})",
                    'ip'          => request()->ip(),
                    'user_id'     => auth()->id(),
                ]);
            } catch (\Throwable $e) {}

            return response()->json([
                'status'        => 1,
                'message'       => "تمت عملية الإرسال بنجاح! تم إرسال الإشعار إلى ({$successCount}) سائق." . ($failedCount > 0 ? " (تعذر الإرسال إلى {$failedCount})" : ""),
                'success_count' => $successCount,
                'failed_count'  => $failedCount,
                'errors'        => array_slice($errors, 0, 5),
            ]);

        } catch (\Exception $e) {
            Log::error('broadcastTaskToDriversWhatsApp Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 0,
                'message' => 'حدث خطأ غير متوقع أثناء معالجة الإرسال: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * إرسال المهمة إلى منصة Go-Tech لطرحها للتمويل الاستثماري
     */
    public function submitTaskToGoTech($id, Request $request)
    {
        try {
            // التحقق من الصلاحيات
            if (!Auth::user()->can('submit_tasks_gotech') && !Auth::user()->can('edit_tasks')) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'ليس لديك صلاحية طرح وإرسال المهام إلى Go-Tech.',
                ], 403);
            }

            $task = Task::findOrFail($id);

            if ($task->gotech_status === 'funded') {
                return response()->json([
                    'status'  => 0,
                    'message' => 'هذه المهمة ممولة بالفعل مسبقاً عبر منصة Go-Tech.',
                ], 422);
            }

            $goTechService = app(\App\Services\GoTechService::class);
            $res = $goTechService->submitTask($task, $request->all());

            if ($res['success']) {
                $gotechNum = $res['gotech_task']['task_number'] ?? '';
                Task_History::create([
                    'task_id'     => $task->id,
                    'action_type' => 'gotech_submitted',
                    'description' => "تم طرح المهمة في منصة Go-Tech للاستثمار برقم ({$gotechNum}) بواسطة " . (Auth::user()?->name ?? 'المسؤول') . "، وحُجبت عن المستثمرين الداخليين لحين البت في تمويلها.",
                    'user_id'     => Auth::id(),
                    'ip'          => $request->ip(),
                ]);
            }

            return response()->json($res, $res['success'] ? 200 : 400);

        } catch (\Exception $e) {
            Log::error("submitTaskToGoTech Error: " . $e->getMessage());
            return response()->json([
                'status'  => 0,
                'message' => 'حدث خطأ أثناء إرسال المهمة إلى Go-Tech: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * فحص وتحديث حالة التمويل للمهمة من Go-Tech
     */
    public function checkGoTechTaskStatus($id)
    {
        try {
            $task = Task::findOrFail($id);
            $externalTaskId = 'TASK-' . $task->id;

            $goTechService = app(\App\Services\GoTechService::class);
            $res = $goTechService->checkTaskStatus($externalTaskId);

            if ($res['success']) {
                $remoteStatus = $res['data']['status'] ?? null;
                $isFunded = $res['data']['is_funded'] ?? false;

                if ($isFunded && $task->gotech_status !== 'funded') {
                    $task->update([
                        'gotech_status'    => 'funded',
                        'gotech_funded_at' => $res['data']['funded_at'] ?? now(),
                    ]);
                } elseif ($remoteStatus && $task->gotech_status !== $remoteStatus) {
                    $task->update(['gotech_status' => $remoteStatus]);
                }

                return response()->json([
                    'status'       => 1,
                    'task_status'  => $task->gotech_status,
                    'remote_data'  => $res['data'],
                    'message'      => "حالة المهمة الحالية في Go-Tech: " . ($task->gotech_status ?: 'غير محددة'),
                ]);
            }

            return response()->json($res, 400);

        } catch (\Exception $e) {
            return response()->json([
                'status'  => 0,
                'message' => 'حدث خطأ أثناء فحص حالة المهمة: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * إلغاء عرض المهمة في Go-Tech وسحبها من سوق الاستثمار وفك الارتباط
     */
    public function cancelGoTechTask(Request $request, $id)
    {
        try {
            $task = Task::findOrFail($id);

            // التحقق من الصلاحيات
            if (!Auth::user()->can('cancel_tasks_gotech') && !Auth::user()->can('edit_tasks')) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'ليس لديك صلاحية فك ارتباط وإلغاء طرح المهام في Go-Tech.',
                ], 403);
            }

            $userName = Auth::user()?->name ?? 'المسؤول';
            $isForce = $request->boolean('force_unlink');

            // إذا تم طلب فك الارتباط القسري (محلياً وفورياً)
            if ($isForce) {
                $task->update(['gotech_status' => 'cancelled']);

                $desc = ($task->gotech_status === 'funded')
                    ? "قام المشرف ({$userName}) بفك ارتباط المهمة وإلغاء حالة تمويل Go-Tech قسرياً، وإعادتها لسوق المستثمرين الداخليين."
                    : "قام المشرف ({$userName}) بفك ارتباط المهمة من Go-Tech قسرياً محلياً، وإعادتها لسوق المستثمرين الداخليين.";

                Task_History::create([
                    'task_id'     => $task->id,
                    'action_type' => 'gotech_force_unlinked',
                    'description' => $desc,
                    'user_id'     => Auth::id(),
                    'ip'          => $request->ip(),
                ]);

                return response()->json([
                    'status'  => 1,
                    'success' => true,
                    'message' => 'تم فك ارتباط المهمة وإلغاء تمويلها بنجاح، وأصبحت متاحة للمستثمرين الداخليين.',
                ]);
            }

            // إذا كانت المهمة ممولة بالفعل ولم يُحدد خيار الإلغاء القسري
            if ($task->gotech_status === 'funded') {
                return response()->json([
                    'status'    => 0,
                    'can_force' => true,
                    'message'   => 'هذه المهمة ممولة بالفعل من قِبل مستثمر في Go-Tech ولا يمكن إلغاؤها عادياً لارتباطها بالتزام مالي. إذا كنت متأكداً وتريد فك الارتباط محلياً يمكنك تأكيد الإلغاء القسري.',
                ], 422);
            }

            // محاولة الإلغاء عبر API الخاص بـ Go-Tech
            $goTechService = app(\App\Services\GoTechService::class);
            $res = $goTechService->cancelTask('TASK-' . $task->id);

            $errMsg = $res['message'] ?? '';
            $isAlreadyCancelledOrNotFound = str_contains($errMsg, 'cancelled')
                || str_contains($errMsg, 'غير موجودة')
                || str_contains($errMsg, 'TASK_NOT_FOUND')
                || str_contains($errMsg, 'TASK_CANNOT_BE_CANCELLED')
                || ($res['code'] ?? 0) === 404;

            if ($res['success'] || $isAlreadyCancelledOrNotFound) {
                $task->update(['gotech_status' => 'cancelled']);

                $historyNote = $res['success']
                    ? "تم فك ارتباط المهمة وإلغاء طلب التمويل من منصة Go-Tech بنجاح بواسطة ({$userName})، وأصبحت متاحة للاستثمار الداخلي."
                    : "تم فك ارتباط المهمة وتحديث حالتها محلياً بواسطة ({$userName}) بعد رد Go-Tech: ({$errMsg})، وأصبحت متاحة للاستثمار الداخلي.";

                Task_History::create([
                    'task_id'     => $task->id,
                    'action_type' => 'gotech_cancelled',
                    'description' => $historyNote,
                    'user_id'     => Auth::id(),
                    'ip'          => $request->ip(),
                ]);

                return response()->json([
                    'status'  => 1,
                    'success' => true,
                    'message' => 'تم فك ارتباط المهمة وإلغاء طلب التمويل بنجاح، وأصبحت متاحة للمستثمرين الداخليين.',
                    'data'    => $res['data'] ?? [],
                ], 200);
            }

            return response()->json([
                'status'    => 0,
                'can_force' => true,
                'message'   => $errMsg ?: 'فشل إلغاء المهمة في Go-Tech. يمكنك تفعيل الإلغاء القسري لفك الارتباط محلياً.',
            ], 400);

        } catch (\Exception $e) {
            Log::error("cancelGoTechTask Error: " . $e->getMessage());
            return response()->json([
                'status'  => 0,
                'message' => 'حدث خطأ أثناء إلغاء ارتباط المهمة: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * جلب المهام المؤهلة للطرح والتمويل في Go-Tech لعرضها في الـ Modal
     */
    public function getEligibleGoTechTasks(Request $request)
    {
        try {
            if (!Auth::user()->can('submit_tasks_gotech') && !Auth::user()->can('edit_tasks')) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'ليس لديك صلاحية استعراض مهام تمويل Go-Tech.',
                ], 403);
            }

            $query = Task::eligibleForGoTechFunding()
                ->with(['customer', 'pickup', 'delivery', 'vehicle_size.type.vehicle'])
                ->latest();

            if ($request->customer_id) {
                $query->where('customer_id', $request->customer_id);
            }

            if ($request->search) {
                $search = trim($request->search);
                $query->where(function ($q) use ($search) {
                    $q->where('id', 'like', "%{$search}%")
                      ->orWhere('customer_task_number', 'like', "%{$search}%")
                      ->orWhereHas('customer', fn($sub) => $sub->where('name', 'like', "%{$search}%"))
                      ->orWhereHas('pickup', fn($sub) => $sub->where('address', 'like', "%{$search}%")->orWhere('contact_name', 'like', "%{$search}%"))
                      ->orWhereHas('delivery', fn($sub) => $sub->where('address', 'like', "%{$search}%")->orWhere('contact_name', 'like', "%{$search}%"));
                });
            }

            $tasks = $query->limit(300)->get();

            // قائمة العملاء المؤهلين للاستثمار للفلتر
            $customers = Customer::where('allow_investment', true)
                ->where('status', 'active')
                ->select('id', 'name')
                ->get();

            $formatted = $tasks->map(function ($task) {
                $pickupAddress = trim((string)($task->pickup?->address ?: ($task->pickup?->contact_name ?: 'غير محدد')));
                $deliveryAddress = trim((string)($task->delivery?->address ?: ($task->delivery?->contact_name ?: 'غير محدد')));

                $vehicleSizeName = $task->vehicle_size?->name ?? '';
                $vehicleTypeName = $task->vehicle_size?->type?->name ?? '';
                $truckName = $task->vehicle_size?->type?->vehicle?->name ?? '';
                $vehicleLabel = trim("{$truckName} {$vehicleTypeName} {$vehicleSizeName}") ?: 'مركبة نقل';

                $amount = max(50, (float)($task->total_price ?: 100));

                return [
                    'id'                   => $task->id,
                    'customer_task_number' => $task->customer_task_number ?: '#' . $task->id,
                    'customer_id'          => $task->customer_id,
                    'customer_name'        => $task->customer?->name ?? 'غير محدد',
                    'route'                => "{$pickupAddress} ⬅️ {$deliveryAddress}",
                    'pickup_address'       => $pickupAddress,
                    'delivery_address'     => $deliveryAddress,
                    'vehicle_label'        => $vehicleLabel,
                    'total_price'          => (float) $task->total_price,
                    'funding_amount'       => $amount,
                    'created_at'           => $task->created_at ? $task->created_at->format('Y-m-d H:i') : '-',
                    'gotech_status'        => $task->gotech_status,
                ];
            });

            $vehicles = $formatted->pluck('vehicle_label')->filter()->unique()->values();
            $routes   = $formatted->pluck('route')->filter()->unique()->values();

            return response()->json([
                'status'    => 1,
                'count'     => $formatted->count(),
                'tasks'     => $formatted,
                'customers' => $customers,
                'vehicles'  => $vehicles,
                'routes'    => $routes,
            ]);

        } catch (\Exception $e) {
            Log::error('getEligibleGoTechTasks Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 0,
                'message' => 'حدث خطأ أثناء جلب المهام المؤهلة: ' . $e->getMessage(),
            ], 500);
        }
    }

    /**
     * إرسال دفعة مهام محددة لطرحها للتمويل في Go-Tech
     */
    public function batchSubmitToGoTech(Request $request)
    {
        try {
            // التحقق من الصلاحيات
            if (!Auth::user()->can('submit_tasks_gotech') && !Auth::user()->can('edit_tasks')) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'ليس لديك صلاحية طرح وإرسال المهام إلى Go-Tech.',
                ], 403);
            }

            $taskIds = $request->input('task_ids', []);
            if (empty($taskIds) || !is_array($taskIds)) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'يرجى تحديد مهمة واحدة على الأقل لطرحها للتمويل.',
                ], 422);
            }

            $expiresMinutes = (int) ($request->input('expires_in_minutes') ?: Settings::getValue('gotech_default_duration_minutes', 120));
            $customAmounts = $request->input('funding_amounts', []); // [taskId => amount]

            // استعلام دقيق مع تحقق من الأهلية
            $tasks = Task::eligibleForGoTechFunding()
                ->whereIn('id', $taskIds)
                ->with(['customer', 'pickup', 'delivery', 'vehicle_size.type.vehicle'])
                ->get();

            if ($tasks->isEmpty()) {
                return response()->json([
                    'status'  => 0,
                    'message' => 'المهام المحددة غير مؤهلة للطرح للتمويل أو تم تمويلها/طرحها مسبقاً.',
                ], 422);
            }

            $goTechService = app(\App\Services\GoTechService::class);
            $succeeded = [];
            $failed = [];

            foreach ($tasks as $task) {
                $fundingAmount = isset($customAmounts[$task->id]) && (float)$customAmounts[$task->id] >= 50
                    ? (float)$customAmounts[$task->id]
                    : max(50, (float)$task->total_price);

                $res = $goTechService->submitTask($task, [
                    'funding_amount'     => $fundingAmount,
                    'expires_in_minutes' => $expiresMinutes,
                ]);

                if ($res['success']) {
                    $gotechNum = $res['gotech_task']['task_number'] ?? ($res['data']['task_number'] ?? '');
                    Task_History::create([
                        'task_id'     => $task->id,
                        'action_type' => 'gotech_submitted',
                        'description' => "تم طرح المهمة ضمن دفعة في Go-Tech برقم ({$gotechNum}) بواسطة " . (Auth::user()?->name ?? 'المسؤول') . "، وحُجبت عن المستثمرين الداخليين.",
                        'user_id'     => Auth::id(),
                        'ip'          => $request->ip(),
                    ]);

                    $succeeded[] = [
                        'task_id'       => $task->id,
                        'task_number'   => $task->customer_task_number ?: '#' . $task->id,
                        'gotech_number' => $gotechNum,
                    ];
                } else {
                    $failed[] = [
                        'task_id'     => $task->id,
                        'task_number' => $task->customer_task_number ?: '#' . $task->id,
                        'reason'      => $res['message'] ?? 'فشل الإرسال إلى Go-Tech',
                    ];
                }
            }

            $successCount = count($succeeded);
            $failCount    = count($failed);

            if ($successCount > 0) {
                $msg = "تم طرح {$successCount} مهمة للتمويل في Go-Tech بنجاح.";
                if ($failCount > 0) {
                    $msg .= " وتعذر إرسال {$failCount} مهمة.";
                }
                return response()->json([
                    'status'    => 1,
                    'message'   => $msg,
                    'succeeded' => $succeeded,
                    'failed'    => $failed,
                ]);
            }

            return response()->json([
                'status'  => 0,
                'message' => 'تعذر طرح المهام للتمويل في Go-Tech: ' . ($failed[0]['reason'] ?? 'خطأ غير معروف'),
                'failed'  => $failed,
            ], 400);

        } catch (\Exception $e) {
            Log::error('batchSubmitToGoTech Error: ' . $e->getMessage());
            return response()->json([
                'status'  => 0,
                'message' => 'حدث خطأ غير متوقع أثناء إرسال المهام إلى Go-Tech: ' . $e->getMessage(),
            ], 500);
        }
    }
}
