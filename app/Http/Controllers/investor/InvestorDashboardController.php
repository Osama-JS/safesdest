<?php

namespace App\Http\Controllers\investor;

use App\Http\Controllers\Controller;
use App\Models\InvestorWalletTransaction;
use App\Models\Task;
use Carbon\Carbon;
use Illuminate\Http\Request;

class InvestorDashboardController extends Controller
{
    public function index(Request $request)
    {
        $investor = auth()->user()->load([
            'investorWallet',
            'userWallet',
            'activeInvestmentContract',
        ]);

        $investorWallet = $investor->investorWallet;
        $personalWallet = $investor->userWallet;
        $contract       = $investor->activeInvestmentContract;

        // إجمالي التمويل التراكمي للمهام (حجم التدوير)
        $totalInvested = (float) ($investorWallet?->transactions()
            ->where('transaction_type', 'debit')
            ->whereNotNull('task_id')
            ->sum('amount') ?? 0);

        if ($totalInvested == 0) {
            $totalInvested = (float) ($investorWallet?->transactions()
                ->where('transaction_type', 'debit')
                ->sum('amount') ?? 0);
        }
        
        // إجمالي العمولات المكتسبة (قبل الخصم العكسي)
        $grossCommissions = (float) ($personalWallet?->transactions()
            ->where('transaction_type', 'credit')
            ->sum('amount') ?? 0);

        // الخصم العكسي للعمولات الملغاة / المستردة (مطابق لـ UserWalletsController)
        $reversedCommissions = (float) ($personalWallet?->transactions()
            ->where('transaction_type', 'debit')
            ->where(function ($q) {
                $q->whereNotNull('task_id')
                  ->orWhere('description', 'LIKE', 'خصم عكسي%');
            })
            ->sum('amount') ?? 0);

        // صافي العمولات المستحقة الفعلية (المكتسب مطروحاً منه الملغي - مطابق لبطاقة Net Earned Commissions)
        $totalCommissions = max(0.00, $grossCommissions - $reversedCommissions);

        // إجمالي العمولات المسحوبة من المحفظة (المسحوبات النقدية الفعلية بدون الخصم العكسي)
        $withdrawnCommissions = (float) ($personalWallet?->transactions()
            ->where('transaction_type', 'debit')->sum('amount') ?? 0);

        // إجمالي رأس المال المودع (إيداعات + إعادة استثمار أرباح)
        $depositedCapital = (float) ($investorWallet?->transactions()
            ->where('transaction_type', 'credit')
            ->whereIn('source_type', ['capital', 'hyperpay'])
            ->sum('amount') ?? 0);

        // إجمالي سحوبات رأس المال
        $withdrawnCapital = (float) ($investorWallet?->transactions()
            ->where('transaction_type', 'debit')
            ->whereNull('task_id')
            ->sum('amount') ?? 0);

        // صافي رأس المال الأساسي للمستثمر
        $baseCapital = max(0, $depositedCapital - $withdrawnCapital);

        $paidTasksCount = Task::where('investor_id', $investor->id)
            ->where('investor_payment_status', 'paid')
            ->count();
        if ($paidTasksCount === 0) {
            $paidTasksCount = Task::where('investor_id', $investor->id)->count();
        }

        $stats = [
            'investment_balance'     => (float) ($investorWallet?->balance ?? 0),
            'personal_balance'       => (float) ($personalWallet?->withdrawable_balance ?? 0),
            'personal_total_balance' => (float) ($personalWallet?->balance ?? 0),
            'withdrawn_commissions'  => $withdrawnCommissions,
            'paid_tasks_count'       => $paidTasksCount,
            'total_commissions'      => $totalCommissions,
            'gross_commissions'      => $grossCommissions,
            'reversed_commissions'   => $reversedCommissions,
            'total_invested'     => $totalInvested,
            'deposited_capital'  => $depositedCapital,
            'capital_withdrawn'  => $withdrawnCapital,
            'base_capital'       => $baseCapital,
            'roi_percentage'     => $baseCapital > 0 ? round(($totalCommissions / $baseCapital) * 100, 2) : 0,
        ];

        // بناء بيانات الرسم البياني التراكمي (رأس المال مقابل العمولات المكتسبة) مع فلتر الفترة الزمنية
        $chartData = $this->buildGrowthChartData($investorWallet, $personalWallet, $request);

        if ($request->boolean('chart_only')) {
            return response()->json($chartData);
        }

        $recentActivity = $investorWallet
            ? InvestorWalletTransaction::where('investor_wallet_id', $investorWallet->id)
                ->with('task')->latest()->take(5)->get()
            : collect();

        return view('investor.dashboard', compact('investor', 'stats', 'recentActivity', 'contract', 'chartData'));
    }

    protected function buildGrowthChartData($investorWallet, $personalWallet, Request $request): array
    {
        $defaultTo   = now()->startOfMonth();
        $defaultFrom = now()->subMonths(5)->startOfMonth();

        try {
            $from = $request->filled('from_month')
                ? Carbon::createFromFormat('Y-m', $request->query('from_month'))->startOfMonth()
                : $defaultFrom;
        } catch (\Throwable $e) {
            $from = $defaultFrom;
        }

        try {
            $to = $request->filled('to_month')
                ? Carbon::createFromFormat('Y-m', $request->query('to_month'))->startOfMonth()
                : $defaultTo;
        } catch (\Throwable $e) {
            $to = $defaultTo;
        }

        if ($from->gt($to)) {
            [$from, $to] = [$to, $from];
        }

        // حد أقصى 36 شهراً لحماية الأداء
        if ($from->diffInMonths($to) > 35) {
            $from = $to->copy()->subMonths(35)->startOfMonth();
        }

        $labels = [];
        $capitalSeries = [];
        $commissionsSeries = [];
        $monthlyCapitalDelta = [];
        $monthlyProfitDelta = [];
        $percentages = [];

        $cursor = $from->copy();
        while ($cursor->lte($to)) {
            $monthStart = $cursor->copy()->startOfMonth();
            $monthEnd   = $cursor->copy()->endOfMonth();

            // رأس المال التراكمي حتى نهاية هذا الشهر
            $depUpTo = (float) ($investorWallet?->transactions()
                ->where('transaction_type', 'credit')
                ->whereIn('source_type', ['capital', 'hyperpay'])
                ->where('created_at', '<=', $monthEnd)
                ->sum('amount') ?? 0);

            $wdUpTo = (float) ($investorWallet?->transactions()
                ->where('transaction_type', 'debit')
                ->whereNull('task_id')
                ->where('created_at', '<=', $monthEnd)
                ->sum('amount') ?? 0);

            $cumCapital = max(0.00, $depUpTo - $wdUpTo);

            // تغيّر رأس المال خلال هذا الشهر فقط
            $depMonth = (float) ($investorWallet?->transactions()
                ->where('transaction_type', 'credit')
                ->whereIn('source_type', ['capital', 'hyperpay'])
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('amount') ?? 0);

            $wdMonth = (float) ($investorWallet?->transactions()
                ->where('transaction_type', 'debit')
                ->whereNull('task_id')
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('amount') ?? 0);

            $capDelta = $depMonth - $wdMonth;

            // العمولات المكتسبة التراكمية (صافي) حتى نهاية هذا الشهر
            $grossUpTo = (float) ($personalWallet?->transactions()
                ->where('transaction_type', 'credit')
                ->where('created_at', '<=', $monthEnd)
                ->sum('amount') ?? 0);

            $revUpTo = (float) ($personalWallet?->transactions()
                ->where('transaction_type', 'debit')
                ->where(function ($q) {
                    $q->whereNotNull('task_id')
                      ->orWhere('description', 'LIKE', 'خصم عكسي%');
                })
                ->where('created_at', '<=', $monthEnd)
                ->sum('amount') ?? 0);

            $cumCommissions = max(0.00, $grossUpTo - $revUpTo);

            // زيادة العمولات خلال هذا الشهر فقط
            $grossMonth = (float) ($personalWallet?->transactions()
                ->where('transaction_type', 'credit')
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('amount') ?? 0);

            $revMonth = (float) ($personalWallet?->transactions()
                ->where('transaction_type', 'debit')
                ->where(function ($q) {
                    $q->whereNotNull('task_id')
                      ->orWhere('description', 'LIKE', 'خصم عكسي%');
                })
                ->whereBetween('created_at', [$monthStart, $monthEnd])
                ->sum('amount') ?? 0);

            $profDelta = $grossMonth - $revMonth;
            $pct = $cumCapital > 0 ? round(($cumCommissions / $cumCapital) * 100, 2) : 0;

            $labels[]              = $cursor->translatedFormat('M Y');
            $capitalSeries[]       = round($cumCapital, 2);
            $commissionsSeries[]   = round($cumCommissions, 2);
            $monthlyCapitalDelta[] = round($capDelta, 2);
            $monthlyProfitDelta[]  = round($profDelta, 2);
            $percentages[]         = $pct;

            $cursor->addMonth();
        }

        return [
            'from_month'     => $from->format('Y-m'),
            'to_month'       => $to->format('Y-m'),
            'labels'         => $labels,
            'capital'        => $capitalSeries,
            'commissions'    => $commissionsSeries,
            'capital_delta'  => $monthlyCapitalDelta,
            'profit_delta'   => $monthlyProfitDelta,
            'percentages'    => $percentages,
        ];
    }
}
