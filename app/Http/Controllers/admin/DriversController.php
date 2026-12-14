<?php

namespace App\Http\Controllers\admin;

use Exception;
use App\Models\Teams;
use App\Models\Driver;
use App\Models\Vehicle;
use App\Models\Form_Field;
use Illuminate\Http\Request;
use App\Models\Form_Template;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use App\Http\Controllers\FunctionsController;
use App\Models\Settings;
use App\Helpers\FileHelper;
use App\Models\Task;
use App\Models\Wallet;
use App\Services\DriverDocumentService;

class DriversController extends Controller
{
    public function __construct()
    {
        $this->middleware('permission:view_drivers', ['only' => ['index', 'getData', 'edit', 'downloadDocument', 'driversForExcelExport', 'exportDriversExcel']]);
        $this->middleware('permission:export_drivers_excel', ['only' => ['driversForExcelExport', 'exportDriversExcel']]);
        $this->middleware('permission:save_drivers', ['only' => ['store']]);
        $this->middleware('permission:status_drivers', ['only' => ['chang_status']]);
        $this->middleware('permission:delete_drivers', ['only' => ['destroy']]);
        $this->middleware('permission:profile_drivers', ['only' => ['show', 'getCustomerTasks']]);
        $this->middleware('permission:wallet_drivers', ['only' => ['']]);
        $this->middleware('permission:manage_wallet_drivers', ['only' => ['']]);
    }


    public function index()
    {
        $templates = Form_Template::all();
        $teams = Teams::all();
        $roles = Role::where('guard_name', 'driver')->get();
        $vehicles = Vehicle::all();
        $driver_template = Settings::where('key', 'driver_template')->first();
        $banks = \App\Models\Bank::where('is_active', true)->get();
        $brokers = \App\Models\User::where('status', 'active')->where(function($q) {
            $q->where('investor', '!=', 1)->orWhereNull('investor');
        })->get();

        return view('admin.drivers.index', compact('templates', 'teams', 'roles', 'vehicles', 'driver_template', 'banks', 'brokers'));
    }

    public function getDrivers(Request $request)
    {
        $search = $request->input('q');

        $drivers = Driver::query();
        // if ($search) {
        //   $drivers->where('team_id', $search);
        // }

        $drivers->select('id', 'name')
            ->limit(20)
            ->get();

        return response()->json(['results' => $drivers]);
    }

    public function getData(Request $request)
    {
        $columns = [
            1 => 'id',
            2 => 'username',
            3 => 'name',
            4 => 'email',
            5 => 'phone',
            6 => 'whatsapp',
            7 => 'team',
            8 => 'role',
            9 => 'tags',
            10 => 'status',
            11 => 'created_at'
        ];


        $totalData = Driver::count();
        $totalFiltered = $totalData;

        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')];
        $dir = $request->input('order.0.dir') ?? 'desc';

        $search = $request->input('search');
        $statusFilter = $request->input('status');

        $query = Driver::query();

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                    ->orWhere('name', 'LIKE', "%{$search}%")
                    ->orWhere('username', 'LIKE', "%{$search}%")
                    ->orWhere('driver_code', 'LIKE', "%{$search}%")
                    ->orWhere('email', 'LIKE', "%{$search}%")
                    ->orWhere('phone', 'LIKE', "%{$search}%")
                    ->orWhereRaw("additional_data::text ILIKE ?", ["%{$search}%"]);
            });
        }
        if (!empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        $totalFiltered = $query->count();

        $drivers = $query
            ->with(['team', 'role', 'tags.tag'])
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->get();


        $data = [];
        $fakeId = $start;


        foreach ($drivers as $val) {

            $data[] = [
                'id' => $val->id,
                'fake_id' => ++$fakeId,
                'driver_code' => $val->driver_code,
                'name' => $val->name,
                'image' => $val->image ? url($val->image) : null,
                'username' => $val->username,
                'email' => $val->email,
                'phone' => $val->phone_code . ' ' . $val->phone,
                'whatsapp' => $val->full_whatsapp_number ? str_replace('+', '', $val->full_whatsapp_number) : 'Not provided',
                'team' => $val->team->name ?? 'No Team',
                'tags' => $val->tags->pluck('tag.name')->implode(', '),
                'role' => $val->role->name ?? "",
                'wallet' => $val->wallet?->id,
                'is_guest' => $val->is_guest,
                'created_at' => $val->created_at->format('Y-m-d H:i'),
                'status' => $val->status,
            ];
        }


        return response()->json([
            'draw' => intval($request->input('draw')),
            'recordsTotal' => $totalData,
            'recordsFiltered' => $totalFiltered,
            'code' => 200,
            'data' => $data,
            'summary' => [
                'total' => Driver::count(),
                'total_active' => Driver::where('status', 'active')->count(),
                'total_verified' => Driver::where('status', 'verified')->count(),
                'total_pending' => Driver::where('status', 'pending')->count(),
                'total_blocked' => Driver::where('status', 'blocked')->count(),
            ]
        ]);
    }

    public function chang_status(Request $req)
    {
        $validator = Validator::make($req->all(), [
            'id' => 'required|exists:drivers,id',
            'status' => 'required',
        ], [
            'id.required' => __('The driver id is required.'),
            'id.exists' => __('The selected driver does not exist.'),
            'status.required' => __('The status field is required.'),
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 0, 'type' => 'error', 'message' => $validator->errors()]);
        }

        try {
            $user = auth()->user();
            if (!$user || !$user->checkDriver($req->id)) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
            }
            $driver = Driver::find($req->id);
            $done = $driver->update(['status' => $req->status]);

            if ($done) {
                // Send notification to driver
                $statusMessages = [
                    'active' => [
                        'title' => 'تم تفعيل حسابك! 🎉',
                        'msg' => 'تمت الموافقة على حسابك، يمكنك الآن البدء في استقبال المهام.'
                    ],
                    'blocked' => [
                        'title' => 'تنبيه: إيقاف الحساب',
                        'msg' => 'تم إيقاف حسابك مؤقتاً، يرجى التواصل مع الإدارة لمزيد من التفاصيل.'
                    ],
                    'verified' => [
                        'title' => 'توثيق الحساب',
                        'msg' => 'تم توثيق حسابك بنجاح.'
                    ]
                ];

                if (isset($statusMessages[$req->status])) {
                    app(\App\Services\NotificationService::class)->send(
                        'driver',
                        [$driver->id],
                        $statusMessages[$req->status]['title'],
                        $statusMessages[$req->status]['msg'],
                        '/images/admin-icon.png',
                        '/images/banner.png',
                        "/profile",
                        'account_status'
                    );
                }
            }

            if (!$done) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('Error to Change Driver Status')]);
            }
            return response()->json(['status' => 1, 'type' => 'success', 'message' => __('Driver Status changed')]);
        } catch (Exception $ex) {
            return response()->json(['status' => 2, 'type' => 'error', 'message' => $ex->getMessage()]);
        }
    }





    public function edit($id)
    {
        $data = Driver::with('brokers')->findOrFail($id);
        $data->img = $data->image ? url($data->image) : null;
        $data->vehicle_type = $data->vehicle_size->vehicle_type_id;
        $data->vehicle = $data->vehicle_size->type->vehicle_id;
        $fields = Form_Field::where('form_template_id', $data->form_template_id)
            ->orderBy('order', 'ASC')
            ->orderBy('id', 'ASC')
            ->get();

        $data->fields = $fields;

        return response()->json($data);
    }

    public function store(Request $req)
    {
        $req->merge([
            'iban_number' => preg_replace('/\s+/', '', $req->iban_number),
        ]);
        $rules = [
            'name' => 'required|string|max:255',
            'email' => 'required|email|unique:drivers,email,' . ($req->id ?? 0),
            'phone' => 'required|unique:drivers,phone,' . ($req->id ?? 0),
            'phone_code' => 'required|string',
            'username' => 'required|unique:drivers,username,' . ($req->id ?? 0),
            'password' => 'nullable|same:confirm-password',
            'address' => 'required|string|max:255',
            'vehicle' => 'required|exists:vehicle_sizes,id',
            'role' => 'nullable|exists:roles,id',
            'team' => 'nullable|exists:teams,id',
            'commission_type' => 'nullable|in:fixed,rate,subscription',
            'commission' => 'required_with:commission_type|min:0',
            'image' => 'nullable|image|mimes:jpeg,png,jpg|max:2048',
            // WhatsApp validation rules
            'phone_is_whatsapp' => 'nullable|boolean',
            'whatsapp_country_code' => 'nullable|string|max:10',
            'whatsapp_number' => 'nullable|string|max:20',
            // Bank details validation rules
            'bank_name' => 'nullable|string|max:255',
            'custom_bank_name' => 'nullable|string|max:255',
            'account_number' => 'nullable|string|min:8|max:30|regex:/^[0-9]+$/',
            'iban_number' => 'nullable|string|size:24|regex:/^SA[0-9]{22}$/',
            'bic_code' => 'nullable|string|max:20',
            'beneficiary_name' => 'nullable|string|max:255',
            'bank_address1' => 'nullable|string|max:255',
            'bank_address2' => 'nullable|string|max:255',
            'bank_city' => 'nullable|string|max:255',
            'bank_country' => 'nullable|string|size:2',
            // Broker fields
            'brokers' => 'nullable|array',
            'brokers.*.broker_id' => 'required_with:brokers|exists:users,id',
            'brokers.*.commission_type' => 'required_with:brokers|in:percentage,fixed',
            'brokers.*.commission_value' => 'required_with:brokers|numeric|min:0',
            'brokers.*.commission_start_date' => 'nullable|date',
        ];

        if ($req->filled('template')) {
            $fields = Form_Field::where('form_template_id', $req->template)->get();

            foreach ($fields as $field) {
                $fieldKey = 'additional_fields.' . $field->name;
                $rules[$fieldKey] = [];

                // لا نضع required للحقول المركبة هنا
                if (!$req->filled('id') && $field->required && !in_array($field->type, ['file_expiration_date', 'file_with_text'])) {
                    $rules[$fieldKey][] = 'required';
                }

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
                        $rules[$fieldKey][] = 'mimes:pdf,doc,docx,xls,xlsx,txt,csv,jpeg,png,jpg,webp,gif';
                        $rules[$fieldKey][] = 'max:10240';
                        break;
                    case 'image':
                        $rules[$fieldKey][] = 'image';
                        $rules[$fieldKey][] = 'mimes:jpeg,png,jpg,webp,gif';
                        $rules[$fieldKey][] = 'max:5120';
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

        DB::beginTransaction();
        $filesToDelete = [];

        try {
            $data = [
                'name' => $req->name,
                'email' => $req->email,
                'phone' => $req->phone,
                'phone_code' => $req->phone_code,
                'username' => $req->username,
                'address' => $req->address,
                'vehicle_size_id' => $req->vehicle,
                'can_edit_profile' => $req->has('can_edit_profile') ? (bool) $req->can_edit_profile : true,
                'role_id' => $req->role ?? null,
                'commission_type' => $req->commission_type,
                'commission' => $req->commission,
                // WhatsApp data processing
                'phone_is_whatsapp' => $req->has('phone_is_whatsapp') ? (bool) $req->phone_is_whatsapp : false,
                // Bank details processing
                'bank_name' => $req->bank_name === 'other' ? $req->custom_bank_name : $req->bank_name,
                'account_number' => $req->account_number,
                'iban_number' => $req->iban_number ? str_replace(' ', '', $req->iban_number) : null,
                'bic_code' => $req->bic_code,
                'beneficiary_name' => $req->beneficiary_name,
                'bank_address1' => $req->bank_address1,
                'bank_address2' => $req->bank_address2,
                'bank_city' => $req->bank_city,
                'bank_country' => $req->bank_country ?? 'SA',
                // broker fields will be synced later
                // 'broker_id' => $req->broker_id,
                // 'broker_commission_type' => $req->broker_commission_type,
                // 'broker_commission_value' => $req->broker_commission_value,
                // 'broker_commission_start_date' => $req->broker_commission_start_date,
            ];

            // Handle WhatsApp number logic
            if ($req->has('phone_is_whatsapp') && $req->phone_is_whatsapp) {
                // If phone is WhatsApp, copy phone data to WhatsApp fields
                $data['whatsapp_country_code'] = $req->phone_code;
                $data['whatsapp_number'] = $req->phone;
            } else {
                // Use separate WhatsApp fields
                $data['whatsapp_country_code'] = $req->whatsapp_country_code;
                $data['whatsapp_number'] = $req->whatsapp_number;
            }

            if ($req->filled('team')) {
                $data['team_id'] = $req->team;
            }

            if ($req->filled('password')) {
                $data['password'] = Hash::make($req->password);
            }

            $structuredFields = [];
            $oldAdditionalData = [];

            if ($req->filled('id')) {
                $existing = Driver::find($req->id);
                if ($existing) {
                    $oldAdditionalData = $existing->additional_data ?? [];

                    if ($existing->form_template_id && $existing->form_template_id != $req->template) {
                        foreach ($oldAdditionalData as $field) {
                            if (in_array($field['type'], ['file', 'image'])) {
                                $filesToDelete[] = $field['value'];
                            }
                        }
                    }
                }
            }

            if ($req->filled('template')) {
                $data['form_template_id'] = $req->template;
                $template = Form_Template::with('fields')->find($req->input('template'));

                foreach ($template->fields as $field) {
                    $fieldName = $field->name;
                    $fieldType = $field->type;

                    if ($field->type === 'file_expiration_date') {
                        $fileFieldName = $fieldName . '_file';
                        $expirationFieldName = $fieldName . '_expiration';

                        // معالجة الملف
                        if ($req->hasFile("additional_fields.$fileFieldName")) {
                            // حذف الملف القديم إذا موجود
                            if (isset($oldAdditionalData[$fieldName]['value'])) {
                                $filesToDelete[] = $oldAdditionalData[$fieldName]['value'];
                            }
                            $path = FileHelper::uploadFile($req->file("additional_fields.$fileFieldName"), 'customers/files');

                            $structuredFields[$fieldName] = [
                                'label' => $field->label,
                                'value' => $path,
                                'expiration' => $req->input("additional_fields.$expirationFieldName"),
                                'type' => $field->type,
                            ];
                        } else {
                            // في حال لم يتم رفع ملف جديد، نحتفظ بالبيانات القديمة مع تحديث تاريخ الانتهاء إذا تم تغييره
                            if (isset($oldAdditionalData[$fieldName])) {
                                $structuredFields[$fieldName] = $oldAdditionalData[$fieldName];
                                if ($req->filled("additional_fields.$expirationFieldName")) {
                                    $structuredFields[$fieldName]['expiration'] = $req->input("additional_fields.$expirationFieldName");
                                }
                            }
                        }
                    } elseif ($field->type === 'file_with_text') {
                        $fileFieldName = $fieldName . '_file';
                        $textFieldName = $fieldName . '_text';

                        // معالجة الملف
                        if ($req->hasFile("additional_fields.$fileFieldName")) {
                            // حذف الملف القديم إذا موجود
                            if (isset($oldAdditionalData[$fieldName]['value'])) {
                                $filesToDelete[] = $oldAdditionalData[$fieldName]['value'];
                            }
                            $path = FileHelper::uploadFile($req->file("additional_fields.$fileFieldName"), 'drivers/files');

                            $structuredFields[$fieldName] = [
                                'label' => $field->label,
                                'value' => $path,
                                'text' => $req->input("additional_fields.$textFieldName"),
                                'type' => $field->type,
                            ];
                        } else {
                            // في حال لم يتم رفع ملف جديد، نحتفظ بالبيانات القديمة مع تحديث النص إذا تم تغييره
                            if (isset($oldAdditionalData[$fieldName])) {
                                $structuredFields[$fieldName] = $oldAdditionalData[$fieldName];
                                if ($req->filled("additional_fields.$textFieldName")) {
                                    $structuredFields[$fieldName]['text'] = $req->input("additional_fields.$textFieldName");
                                }
                            }
                        }
                    } elseif (in_array($fieldType, ['file', 'image'])) {
                        if ($req->hasFile("additional_fields.$fieldName")) {
                            if (isset($oldAdditionalData[$fieldName]['value'])) {
                                $filesToDelete[] = $oldAdditionalData[$fieldName]['value'];
                            }

                            $path = FileHelper::uploadFile($req->file("additional_fields.$fieldName"), 'drivers/files');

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
                        }
                    }
                }

                $data['additional_data'] = $structuredFields;
            }

            $oldImage = null;

            if ($req->filled('id')) {
                $find = Driver::findOrFail($req->id);
                if (!$find) {
                    return response()->json(['status' => 2, 'error' => __('Can not find the selected Driver')]);
                }
                $user = auth()->user();
                if (!$user || !$user->checkDriver($find->id)) {
                    return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
                }

                $oldImage = $find->image;

                if ($req->hasFile('image')) {
                    $data['image'] = (new FunctionsController())->convert($req->image, 'drivers');
                }

                $done = $find->update($data);

                if ($req->role) {
                    $find->syncRoles($req->role);
                }
            } else {
                if ($req->hasFile('image')) {
                    $data['image'] = (new FunctionsController())->convert($req->image, 'drivers');
                }

                $done = Driver::create($data);

                if ($req->role) {
                    $role = Role::find($req->role);
                    if ($role) {
                        $done->assignRole($role->name);
                    }
                }

                (new WalletsController())->store('driver', $done->id, true);
            }

            if ($req->has('brokers') && is_array($req->brokers)) {
                $syncData = [];
                foreach ($req->brokers as $broker) {
                    if (!empty($broker['broker_id'])) {
                        $syncData[$broker['broker_id']] = [
                            'commission_type' => $broker['commission_type'] ?? 'percentage',
                            'commission_value' => $broker['commission_value'] ?? 0,
                            'commission_start_date' => $broker['commission_start_date'] ?? null,
                        ];
                    }
                }
                
                $driverInstance = isset($find) ? $find : $done;
                if ($driverInstance) {
                    $driverInstance->brokers()->sync($syncData);
                }
            }

            if (!$done) {
                DB::rollBack();
                if ($req->hasFile('image')) {
                    unlink($data['image']);
                }
                return response()->json(['status' => 2, 'error' => __('Error: can not save the Driver')]);
            }

            DB::commit();

            foreach ($filesToDelete as $file) {
                FileHelper::deleteFileIfExists($file);
            }

            if ($oldImage && $req->hasFile('image')) {
                unlink($oldImage);
            }

            return response()->json([
                'status' => 1,
                'success' => __('Driver saved successfully'),
            ]);
        } catch (\Exception $ex) {
            DB::rollBack();
            return response()->json([
                'status' => 2,
                'error' => $ex->getMessage()
            ]);
        }
    }



    public function createWallet(Request $req)
    {
        $validator = Validator::make($req->all(), [
            'id' => 'required|exists:drivers,id',
        ]);
        if ($validator->fails()) {
            return response()->json(['status' => 0, 'type' => 'error', 'message' => $req->id]);
        }

        try {
            $find = Driver::find($req->id);
            if ($find->status != 'active') {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => 'Drive is not active']);
            }
            if ($find->wallet) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => 'Wallet already exists']);
            }
            $wallet = Wallet::where('user_type', 'driver')->where('driver_id', $req->id)->first();
            if ($wallet) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => 'this wallet already exist']);
            }
            $done = (new WalletsController())->store('driver', $req->id, true);

            if (!$done) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => 'error to create Wallet']);
            }
            return response()->json(['status' => 1, 'type' => 'success', 'message' => 'Wallet created successfully']);
        } catch (Exception $ex) {
            return response()->json(['status' => 2, 'type' => 'error', 'message' => $ex->getMessage()]);
        }
    }

    public function destroy(Request $req)
    {
        DB::beginTransaction();

        try {
            $find = Driver::with(['wallet', 'transactions', 'tasks', 'possible_tasks', 'tags'])->findOrFail($req->id);

            if (!$find) {
                return response()->json(['status' => 2, 'error' => __('Can not find the selected Driver')]);
            }

            $user = auth()->user();
            if (!$user || !$user->checkDriver($find->id)) {
                return response()->json(['status' => 2, 'type' => 'error', 'message' => __('You do not have permission to do actions to this record')]);
            }

            // حذف المحفظة إن وُجدت
            if ($find->wallet) {
                $find->wallet->delete();
            }

            // التحقق من وجود علاقات (نشاطات)
            $hasRelations =
                $find->transactions()->exists() ||
                $find->tasks()->exists() ||
                $find->possible_tasks()->exists() ||
                $find->tags()->exists();

            // حذف نهائي إذا لا يوجد علاقات
            if (!$hasRelations) {
                $find->forceDelete();
            } else {
                $find->delete(); // soft delete
            }

            DB::commit();
            return response()->json(['status' => 1, 'success' => __('Driver deleted')]);
        } catch (Exception $ex) {
            DB::rollBack();
            return response()->json(['status' => 2, 'error' => $ex->getMessage()]);
        }
    }











    public function show(Request $req)
    {
        $data = Driver::with([
            'team.teamWallet',
            'vehicle_size.type.vehicle',
            'role',
            'wallet',
            'broker',
            'brokers',
        ])->findOrFail($req->id);

        // 1. إحصائيات المهام والأداء
        $tasksBase = Task::where('driver_id', $data->id);
        $totalTasks = (clone $tasksBase)->count();
        $completedTasks = (clone $tasksBase)->where('status', 'completed')->count();
        $canceledTasks = (clone $tasksBase)->whereIn('status', ['canceled', 'refund'])->count();
        $runningTasks = (clone $tasksBase)->whereNotIn('status', ['completed', 'canceled', 'refund'])->count();
        $completionRate = $totalTasks > 0 ? round(($completedTasks / $totalTasks) * 100, 1) : 0;

        $completedEarningsRow = (clone $tasksBase)
            ->where('status', 'completed')
            ->selectRaw('COALESCE(SUM(total_price), 0) as total_value, COALESCE(SUM(total_price - COALESCE(commission, 0)), 0) as driver_earnings')
            ->first();

        $thisMonthTasks = (clone $tasksBase)
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();

        $thisMonthCompleted = (clone $tasksBase)
            ->where('status', 'completed')
            ->whereYear('created_at', now()->year)
            ->whereMonth('created_at', now()->month)
            ->count();

        $taskStats = [
            'total'                 => $totalTasks,
            'completed'             => $completedTasks,
            'running'               => $runningTasks,
            'canceled'              => $canceledTasks,
            'completion_rate'       => $completionRate,
            'total_tasks_value'     => (float) ($completedEarningsRow->total_value ?? 0),
            'total_driver_earnings' => (float) ($completedEarningsRow->driver_earnings ?? 0),
            'this_month_tasks'      => $thisMonthTasks,
            'this_month_completed'  => $thisMonthCompleted,
        ];

        // 2. إحصائيات المحفظة والحركات
        $wallet = $data->wallet;
        $recentTransactions = collect();
        $walletStats = [
            'exists'             => (bool) $wallet,
            'wallet_id'          => $wallet?->id,
            'status'             => $wallet?->status ?? 0,
            'debt_ceiling'       => (float) ($wallet?->debt_ceiling ?? 0),
            'credit'             => 0.0,
            'credit_count'       => 0,
            'debit'              => 0.0,
            'debit_count'        => 0,
            'balance'            => 0.0,
            'total_transactions' => 0,
            'last_transaction'   => null,
        ];

        if ($wallet) {
            $creditSum = (float) $wallet->transactions()->where('transaction_type', 'credit')->sum('amount');
            $creditCount = $wallet->transactions()->where('transaction_type', 'credit')->count();
            $debitSum = (float) $wallet->transactions()->where('transaction_type', 'debit')->sum('amount');
            $debitCount = $wallet->transactions()->where('transaction_type', 'debit')->count();
            $lastTxAt = $wallet->transactions()->latest('created_at')->value('created_at');

            $walletStats = [
                'exists'             => true,
                'wallet_id'          => $wallet->id,
                'status'             => $wallet->status,
                'debt_ceiling'       => (float) ($wallet->debt_ceiling ?? 0),
                'credit'             => $creditSum,
                'credit_count'       => $creditCount,
                'debit'              => $debitSum,
                'debit_count'        => $debitCount,
                'balance'            => $creditSum - $debitSum,
                'total_transactions' => $creditCount + $debitCount,
                'last_transaction'   => $lastTxAt ? \Carbon\Carbon::parse($lastTxAt)->format('Y-m-d H:i') : null,
            ];

            $recentTransactions = $wallet->transactions()
                ->with('task')
                ->orderByDesc('id')
                ->limit(30)
                ->get();
        }

        // 3. التحويلات البنكية (HyperPay Payouts) وطلبات السحب
        $payoutsBase = \App\Models\HyperpayPayout::where(function ($q) use ($data, $wallet) {
            $q->where('driver_id', $data->id);
            if ($wallet) {
                $q->orWhere('wallet_id', $wallet->id);
            }
        });

        $payoutStats = [
            'total_count'      => (clone $payoutsBase)->count(),
            'completed_count'  => (clone $payoutsBase)->where('status', 'completed')->count(),
            'completed_amount' => (float) (clone $payoutsBase)->where('status', 'completed')->sum('amount'),
            'pending_count'    => (clone $payoutsBase)->whereIn('status', ['pending_approval', 'pending', 'processing'])->count(),
            'pending_amount'   => (float) (clone $payoutsBase)->whereIn('status', ['pending_approval', 'pending', 'processing'])->sum('amount'),
            'failed_count'     => (clone $payoutsBase)->whereIn('status', ['failed', 'rejected'])->count(),
        ];

        $recentPayouts = (clone $payoutsBase)
            ->with(['creator', 'approver'])
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        $withdrawalsBase = \App\Models\WithdrawalRequest::where('driver_id', $data->id);
        $payoutStats['pending_withdrawals_count'] = (clone $withdrawalsBase)->where('status', 'pending')->count();
        $payoutStats['pending_withdrawals_amount'] = (float) (clone $withdrawalsBase)->where('status', 'pending')->sum('amount_requested');

        $recentWithdrawals = (clone $withdrawalsBase)
            ->orderByDesc('id')
            ->limit(20)
            ->get();

        return view('admin.drivers.show', compact(
            'data',
            'taskStats',
            'walletStats',
            'payoutStats',
            'recentTransactions',
            'recentPayouts',
            'recentWithdrawals'
        ));
    }

    public function getCustomerTasks(Request $request)
    {
        $columns = [
            2 => 'task_id',
            3 => 'status',
            4 => 'price',
            8 => 'created_at'
        ];

        $totalData = Task::where('driver_id', $request->driver)->count();
        $totalFiltered = $totalData;

        $limit = $request->input('length');
        $start = $request->input('start');
        $order = $columns[$request->input('order.0.column')] ?? 'id';
        $dir = $request->input('order.0.dir') ?? 'desc';

        $search = $request->input('search');
        $statusFilter = $request->input('status');

        $query = Task::where('driver_id', $request->driver);

        if (!empty($search)) {
            $query->where(function ($q) use ($search) {
                $q->where('id', 'LIKE', "%{$search}%")
                    ->orWhere('id', 'LIKE', "%{$search}%");
            });
        }
        if (!empty($statusFilter)) {
            $query->where('status', $statusFilter);
        }

        $totalFiltered = $query->count();


        $items = $query
            ->offset($start)
            ->limit($limit)
            ->orderBy($order, $dir)
            ->get();

        $data = [];
        foreach ($items as $item) {
            $data[] = [
                'task_id' => $item->id,
                'status' => $item->status,
                'price' => $item->total_price,
                'commission' => $item->commission,
                'created_at' => $item->created_at->format('Y-m-d H:i'),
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

    /**
     * تحميل ملف الفسح أو التصريح للسائق مباشرة (بيانات وملفات السائق فقط بدون مهمة).
     */
    public function downloadDocument(Request $request, $id, DriverDocumentService $docService)
    {
        $type = $request->query('type', 'clearance');
        abort_unless(in_array($type, ['clearance', 'permit'], true), 422, 'نوع الملف غير صالح');

        $driver = Driver::findOrFail($id);
        $pdf = $docService->buildPdf(null, $driver, $type);
        $filename = $type . '_driver_' . $driver->id . '.pdf';

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'attachment; filename="' . $filename . '"');
    }

    /**
     * جلب قائمة السائقين (مع Pagination وبحث وفلترة من الخادم) وقوالبهم لتهيئة نافذة التصدير إلى Excel.
     */
    public function driversForExcelExport(Request $request)
    {
        $perPage = min(100, max(10, (int) $request->query('per_page', 25)));
        $search  = trim((string) $request->query('search', ''));
        $status  = (string) $request->query('status', 'all');

        $query = Driver::with(['team:id,name', 'vehicle_size.type.vehicle'])
            ->select(['id', 'name', 'driver_code', 'phone', 'phone_code', 'status', 'team_id', 'vehicle_size_id', 'form_template_id'])
            ->orderByDesc('id');

        if ($status === 'active') {
            $query->where('status', 'active');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $like = "%{$search}%";
                $q->where('name', 'ILIKE', $like)
                    ->orWhere('driver_code', 'ILIKE', $like)
                    ->orWhere('phone', 'ILIKE', $like)
                    ->orWhereHas('team', fn($tq) => $tq->where('name', 'ILIKE', $like));
                if (is_numeric($search)) {
                    $q->orWhere('id', (int) $search);
                }
            });
        }

        if ($request->boolean('ids_only')) {
            return response()->json([
                'status' => 1,
                'ids'    => $query->pluck('id')->values(),
            ]);
        }

        $paginated = $query->paginate($perPage);

        $drivers = $paginated->getCollection()->map(function ($d) {
            $vehicleName = trim(($d->vehicle_size?->type?->vehicle?->name ?? '') . ' ' . ($d->vehicle_size?->type?->name ?? '') . ' ' . ($d->vehicle_size?->name ?? ''));
            return [
                'id'           => $d->id,
                'driver_code'  => $d->driver_code ?: ('#' . $d->id),
                'name'         => $d->name,
                'phone'        => trim(($d->phone_code ? $d->phone_code . ' ' : '') . ($d->phone ?? '')),
                'team_name'    => $d->team?->name ?? 'سائق فردي',
                'vehicle_name' => $vehicleName ?: '—',
                'status'       => $d->status,
            ];
        })->values();

        $payload = [
            'status'     => 1,
            'drivers'    => $drivers,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
                'from'         => $paginated->firstItem() ?? 0,
                'to'           => $paginated->lastItem() ?? 0,
            ],
        ];

        if ($request->boolean('include_templates', true)) {
            $payload['templates'] = Form_Template::with(['fields' => fn($q) => $q->orderBy('order', 'ASC')->orderBy('id', 'ASC')])
                ->orderBy('id')
                ->get()
                ->map(fn($tpl) => [
                    'id'     => $tpl->id,
                    'name'   => $tpl->name,
                    'fields' => $tpl->fields->map(fn($f) => [
                        'name'  => $f->name,
                        'label' => $f->label,
                        'type'  => $f->type,
                    ])->values(),
                ])->values();
            $payload['default_template_id'] = (int) Settings::getValue('driver_template', 2);
        }

        return response()->json($payload);
    }

    /**
     * تصدير بيانات السائقين المحددين إلى Excel مع رابط ملف الفسح أو التصريح المؤمّن (بدون مهمة).
     */
    public function exportDriversExcel(Request $request, DriverDocumentService $docService)
    {
        $request->validate([
            'driver_ids'    => 'required|array|min:1',
            'driver_ids.*'  => 'integer',
            'doc_type'      => 'required|in:clearance,permit',
            'link_ttl_days' => 'nullable|integer|in:0,7,30,90',
            'mapping'       => 'nullable|array',
        ]);

        $drivers = Driver::whereIn('id', $request->input('driver_ids', []))
            ->orderByDesc('id')
            ->get();

        if ($drivers->isEmpty()) {
            return response()->json([
                'status'  => 0,
                'message' => 'لم يتم العثور على سائقين ضمن التحديد.',
            ], 422);
        }

        return $docService->buildDriversExcelResponse(
            $drivers,
            $request->input('doc_type', 'clearance'),
            (int) $request->input('link_ttl_days', 30),
            $request->input('mapping', [])
        );
    }
}

