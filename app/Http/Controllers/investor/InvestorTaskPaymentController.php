<?php

namespace App\Http\Controllers\investor;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Services\InvestorPaymentService;
use App\Services\PdfService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;
use App\Exports\InvestorFundedTasksExport;

class InvestorTaskPaymentController extends Controller
{
    public function __construct(
        private InvestorPaymentService $paymentService,
        private PdfService $pdfService
    ) {}

    /**
     * عرض المهام المتاحة للدفع (للمستثمر بالمهام فقط)
     */
    public function index(Request $request)
    {
        $investor = auth()->user();
        $contract = $investor->activeInvestmentContract;

        if (!$contract || $contract->contract_type !== 'task_investment') {
            return redirect()->route('investor.dashboard')
                ->with('error', __('Task payment page only for task investors'));
        }

        $contract?->loadMissing(['brokers', 'broker']);

        $investorWallet  = $investor->investorWallet;
        $reservedCapital = (float) ($investorWallet?->reserved_capital ?? 0);
        $walletBalance   = (float) ($investorWallet?->available_balance ?? 0);

        $query = Task::availableForInvestorPayment()
            ->whereNotNull('customer_id')
            ->with(['customer.userCommissions.user', 'brokers', 'driver.brokers', 'pickup', 'delivery', 'ad'])
            ->latest();

        // فلتر العملاء المخصصين
        if (!empty($contract->filter_customer_ids)) {
            $query->whereIn('customer_id', $contract->filter_customer_ids);
        }

        // فلتر الحد الأدنى لعمولة المنصة (نتحقق من جدول المهام أو جدول الإعلانات)
        if ($contract->min_commission_threshold > 0) {
            $query->where(function ($q) use ($contract) {
                $q->where('commission', '>=', $contract->min_commission_threshold)
                  ->orWhereHas('ad', function ($sub) use ($contract) {
                      $sub->where('service_commission', '>=', $contract->min_commission_threshold);
                  });
            });
        }

        // فلتر البحث
        if ($request->search) {
            $query->where('id', 'like', "%{$request->search}%");
        }

        $tasks = $query->paginate(15)->withQueryString();

        return view('investor.task-payment.index', compact(
            'investor', 'contract', 'tasks', 'walletBalance', 'reservedCapital'
        ));
    }

    /**
     * دفع قيمة مهمة محددة
     */
    public function pay(Request $request, Task $task)
    {
        $request->validate([
            'password' => 'required|string',
        ]);

        $investor = auth()->user();

        // التحقق من صحة كلمة المرور
        if (!Hash::check($request->password, $investor->password)) {
            return back()->with('error', __('Password incorrect'));
        }

        $contract = $investor->activeInvestmentContract;

        if (!$contract || $contract->contract_type !== 'task_investment') {
            return back()->with('error', __('Not authorized'));
        }

        try {
            $this->paymentService->payTask($investor, $task, $contract);
            return back()->with('success', __('Task paid successfully', ['id' => $task->id]));
        } catch (\Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }

    /**
     * عرض المهام التي دفع قيمتها هذا المستثمر
     */
    public function paidTasks(Request $request)
    {
        $investor = auth()->user();
        $wallet = $investor->userWallet;

        $canViewCustomerNames = (bool) $investor->can_view_task_customer_names;

        $baseQuery = Task::where('investor_id', $investor->id)
            ->when($request->from, fn($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to,   fn($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->search, function($q, $s) use ($canViewCustomerNames) {
                $q->where(function($query) use ($s, $canViewCustomerNames) {
                    $query->where('id', 'like', "%{$s}%");
                    if ($canViewCustomerNames) {
                        $query->orWhereHas('customer', fn($sub) => $sub->where('name', 'like', "%{$s}%"));
                    }
                });
            });

        // حساب إجمالي العمولات المستحقة لكافة المهام المطابقة (وليس للصفحة الحالية فقط)
        $totalEarnedCommissions = 0.0;
        if ($wallet) {
            $matchingTaskIdsSubquery = (clone $baseQuery)->select('id');

            $grossTaskCommissions = (float) \App\Models\UserWalletTransaction::where('user_wallet_id', $wallet->id)
                ->where('transaction_type', 'credit')
                ->whereIn('task_id', $matchingTaskIdsSubquery)
                ->sum('amount');

            $reversedTaskCommissions = (float) \App\Models\UserWalletTransaction::where('user_wallet_id', $wallet->id)
                ->where('transaction_type', 'debit')
                ->whereIn('task_id', $matchingTaskIdsSubquery)
                ->sum('amount');

            $totalEarnedCommissions = max(0.0, $grossTaskCommissions - $reversedTaskCommissions);
        }

        $tasks = (clone $baseQuery)
            ->with([
                'customer',
                'pickup',
                'delivery',
                'ad',
                'vehicle_size',
                'userWalletTransactions' => function($q) use ($wallet) {
                    if ($wallet) {
                        $q->where('user_wallet_id', $wallet->id);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                }
            ])
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('investor.paid-tasks.index', compact('investor', 'tasks', 'totalEarnedCommissions'));
    }

    /**
     * تصدير تقرير إكسل لسجل المهام الممولة
     */
    public function exportPaidTasks(Request $request)
    {
        $investor = auth()->user();
        $wallet   = $investor->userWallet;
        $contract = $investor->activeInvestmentContract;

        $canViewCustomerNames = (bool) $investor->can_view_task_customer_names;

        $tasks = Task::where('investor_id', $investor->id)
            ->with([
                'customer',
                'pickup',
                'delivery',
                'ad',
                'vehicle_size.type',
                'userWalletTransactions' => function ($q) use ($wallet) {
                    if ($wallet) {
                        $q->where('user_wallet_id', $wallet->id);
                    } else {
                        $q->whereRaw('1 = 0');
                    }
                }
            ])
            ->when($request->from,   fn($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to,     fn($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when($request->search, function ($q, $s) use ($canViewCustomerNames) {
                $q->where(function ($query) use ($s, $canViewCustomerNames) {
                    $query->where('id', 'like', "%{$s}%");
                    if ($canViewCustomerNames) {
                        $query->orWhereHas('customer', fn($sub) => $sub->where('name', 'like', "%{$s}%"));
                    }
                });
            })
            ->latest()
            ->get();

        return Excel::download(
            new InvestorFundedTasksExport($tasks, $investor, $contract, $wallet?->id, $canViewCustomerNames),
            'funded_tasks_' . now()->format('Y-m-d') . '.xlsx'
        );
    }

    /**
     * تحميل تقرير المهمة للمستثمر
     */
    public function downloadReport(Task $task)
    {
        $investor = auth()->user();

        // التأكد أن المستثمر هو من مول هذه المهمة
        if ($task->investor_id !== $investor->id) {
            return back()->with('error', __('Report access denied'));
        }

        $task->load(['customer', 'pickup', 'delivery', 'vehicle_size', 'order', 'user', 'driver']);

        $canViewCustomerNames = (bool) $investor->can_view_task_customer_names;

        if ($canViewCustomerNames) {
            $customerName = optional($task->customer)->name ?? optional($task->user)->name ?? 'user';
            $file_name = sprintf('%s_%s', $task->id, Str::slug($customerName, '_'));
        } else {
            // إخفاء اسم العميل بالكامل من ملف التقرير واسم الملف عند تعطيل الصلاحية
            $task->setRelation('customer', null);
            $task->setRelation('user', null);
            $file_name = (string) $task->id;
        }

        if ($task->driver) {
            $file_name .= "_{$task->driver->name}";
        }

        return $this->pdfService->generate('admin.tasks.report_pdf', [
            'task' => $task
        ], "Task_Report_{$file_name}.pdf");
    }
}
