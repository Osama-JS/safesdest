<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class InvestorInvoicesController extends Controller
{
    public const STATUS_LABELS = [
        'unpaid'   => 'غير مدفوعة',
        'paid'     => 'مدفوعة',
        'approved' => 'معتمدة',
    ];

    public function __construct()
    {
        $this->middleware('permission:view_investors');
    }

    public function index(Request $request, $investorId = null)
    {
        $selectedInvestor = null;
        if ($investorId !== null) {
            $selectedInvestor = User::findOrFail((int) $investorId);
        } elseif ($request->filled('investor_id') && $request->input('investor_id') !== 'all') {
            $selectedInvestor = User::find((int) $request->input('investor_id'));
        }

        $investors = User::where('investor', true)->orderBy('name')->get(['id', 'name']);
        $customers = Customer::orderBy('name')->get(['id', 'name']);
        $statuses  = self::STATUS_LABELS;

        return view('admin.investors.invoices', compact('investors', 'customers', 'statuses', 'selectedInvestor'));
    }

    /**
     * بناء البيانات المجمعة لكل (فاتورة × مستثمر) بدقة وبدون مضاعفة صفوف.
     */
    protected function buildAggregatedRows(Request $request): array
    {
        $baseQuery = DB::table('customer_invoice_items as cii')
            ->join('customer_invoices as ci', 'ci.id', '=', 'cii.customer_invoice_id')
            ->join('tasks as t', 't.id', '=', 'cii.task_id')
            ->join('customers as c', 'c.id', '=', 'ci.customer_id')
            ->join('users as u', 'u.id', '=', 't.investor_id')
            ->whereNull('ci.deleted_at')
            ->where('ci.status', '!=', 'cancelled')
            ->whereNotNull('t.investor_id')
            ->select([
                'ci.id as invoice_id',
                'ci.invoice_number',
                'ci.accounting_reference_no',
                'ci.status as invoice_status',
                'ci.issue_date',
                'ci.due_date',
                'ci.total_amount',
                'ci.paid_amount',
                'ci.remaining_amount',
                'ci.customer_id',
                'c.name as customer_name',
                't.investor_id',
                'u.name as investor_name',
                't.id as task_id',
                'cii.amount as item_amount',
            ]);

        if ($request->filled('investor_id') && $request->input('investor_id') !== 'all') {
            $baseQuery->where('t.investor_id', (int) $request->input('investor_id'));
        }
        if ($request->filled('customer_id') && $request->input('customer_id') !== 'all') {
            $baseQuery->where('ci.customer_id', (int) $request->input('customer_id'));
        }
        if ($request->filled('status') && $request->input('status') !== 'all') {
            $baseQuery->where('ci.status', (string) $request->input('status'));
        }
        if ($request->filled('date_from')) {
            $baseQuery->whereDate('ci.issue_date', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $baseQuery->whereDate('ci.issue_date', '<=', $request->input('date_to'));
        }
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $baseQuery->where(function ($q) use ($search) {
                $like = "%{$search}%";
                $q->where('ci.invoice_number', 'ILIKE', $like)
                  ->orWhere('ci.accounting_reference_no', 'ILIKE', $like)
                  ->orWhere('c.name', 'ILIKE', $like)
                  ->orWhere('u.name', 'ILIKE', $like);
                if (is_numeric($search)) {
                    $q->orWhere('ci.id', (int) $search)
                      ->orWhere('t.id', (int) $search);
                }
            });
        }

        $items = $baseQuery->orderByDesc('ci.id')->get();
        if ($items->isEmpty()) {
            return [];
        }

        $invoiceIds  = $items->pluck('invoice_id')->unique()->values()->all();
        $taskIds     = $items->pluck('task_id')->unique()->values()->all();
        $investorIds = $items->pluck('investor_id')->unique()->values()->all();

        // إجمالي عدد المهام في كل فاتورة
        $invoiceTotalTasksMap = DB::table('customer_invoice_items')
            ->whereIn('customer_invoice_id', $invoiceIds)
            ->selectRaw('customer_invoice_id, COUNT(DISTINCT task_id) as total_cnt')
            ->groupBy('customer_invoice_id')
            ->pluck('total_cnt', 'customer_invoice_id');

        // تجميع حركات محفظة الاستثمار لكل (investor_id, task_id)
        // ملاحظة: عند سداد العميل للفاتورة يُعاد رأس المال للمستثمر بحركة credit (refund/capital_return)
        // لذلك فإن المبلغ المُستثمَر فعلياً في المهمة هو إجمالي حركات debit (رأس المال المصروف).
        $investTxRows = DB::table('investor_wallet_transactions as iwt')
            ->join('investor_wallets as iw', 'iw.id', '=', 'iwt.investor_wallet_id')
            ->whereIn('iw.user_id', $investorIds)
            ->whereIn('iwt.task_id', $taskIds)
            ->where('iwt.transaction_type', 'debit')
            ->selectRaw("
                iw.user_id as investor_id,
                iwt.task_id,
                SUM(iwt.amount) as debit_sum
            ")
            ->groupBy('iw.user_id', 'iwt.task_id')
            ->get();

        $investMap = [];
        foreach ($investTxRows as $r) {
            $key = "{$r->investor_id}_{$r->task_id}";
            $investMap[$key] = (float) $r->debit_sum;
        }

        // تجميع حركات محفظة العمولات لكل (investor_id, task_id)
        $commTxRows = DB::table('user_wallet_transactions as uwt')
            ->join('user_wallets as uw', 'uw.id', '=', 'uwt.user_wallet_id')
            ->whereIn('uw.user_id', $investorIds)
            ->whereIn('uwt.task_id', $taskIds)
            ->selectRaw("
                uw.user_id as investor_id,
                uwt.task_id,
                SUM(CASE WHEN uwt.transaction_type = 'credit' THEN uwt.amount ELSE 0 END) as gross_sum,
                SUM(CASE WHEN uwt.transaction_type = 'debit' THEN uwt.amount ELSE 0 END) as rev_sum
            ")
            ->groupBy('uw.user_id', 'uwt.task_id')
            ->get();

        $commMap = [];
        foreach ($commTxRows as $r) {
            $key = "{$r->investor_id}_{$r->task_id}";
            $commMap[$key] = [
                'gross' => (float) $r->gross_sum,
                'rev'   => (float) $r->rev_sum,
                'net'   => max(0.0, (float) $r->gross_sum - (float) $r->rev_sum),
            ];
        }

        // تجميع حسب (invoice_id, investor_id)
        $grouped = [];
        foreach ($items as $it) {
            $gk = "{$it->invoice_id}_{$it->investor_id}";
            if (!isset($grouped[$gk])) {
                $isOverdue = !in_array($it->invoice_status, ['paid', 'cancelled'], true)
                    && !empty($it->due_date)
                    && Carbon::parse($it->due_date)->isPast();

                $grouped[$gk] = [
                    'invoice_id'                => (int) $it->invoice_id,
                    'invoice_number'            => $it->invoice_number,
                    'accounting_reference_no'   => $it->accounting_reference_no ?: '—',
                    'invoice_status'            => $it->invoice_status,
                    'status_label'              => self::STATUS_LABELS[$it->invoice_status] ?? $it->invoice_status,
                    'is_overdue'                => $isOverdue,
                    'issue_date'                => $it->issue_date ? Carbon::parse($it->issue_date)->format('Y-m-d') : '—',
                    'due_date'                  => $it->due_date ? Carbon::parse($it->due_date)->format('Y-m-d') : '—',
                    'total_amount'              => (float) $it->total_amount,
                    'paid_amount'               => (float) $it->paid_amount,
                    'remaining_amount'          => (float) $it->remaining_amount,
                    'customer_id'               => (int) $it->customer_id,
                    'customer_name'             => $it->customer_name,
                    'investor_id'               => (int) $it->investor_id,
                    'investor_name'             => $it->investor_name,
                    'task_ids_seen'             => [],
                    'funded_tasks_count'        => 0,
                    'total_invoice_tasks_count' => (int) ($invoiceTotalTasksMap[$it->invoice_id] ?? 0),
                    'invoice_items_sum'         => 0.0,
                    'total_invested'            => 0.0,
                    'gross_profit'              => 0.0,
                    'reversed_profit'           => 0.0,
                    'net_profit'                => 0.0,
                ];
            }

            $grouped[$gk]['invoice_items_sum'] += (float) $it->item_amount;

            if (!isset($grouped[$gk]['task_ids_seen'][$it->task_id])) {
                $grouped[$gk]['task_ids_seen'][$it->task_id] = true;
                $grouped[$gk]['funded_tasks_count']++;

                $tk = "{$it->investor_id}_{$it->task_id}";
                $grouped[$gk]['total_invested']  += $investMap[$tk] ?? 0.0;
                $grouped[$gk]['gross_profit']    += $commMap[$tk]['gross'] ?? 0.0;
                $grouped[$gk]['reversed_profit'] += $commMap[$tk]['rev'] ?? 0.0;
                $grouped[$gk]['net_profit']      += $commMap[$tk]['net'] ?? 0.0;
            }
        }

        $rows = [];
        foreach ($grouped as $g) {
            unset($g['task_ids_seen']);
            $g['invoice_items_sum'] = round($g['invoice_items_sum'], 2);
            $g['total_invested']    = round($g['total_invested'], 2);
            $g['gross_profit']      = round($g['gross_profit'], 2);
            $g['reversed_profit']   = round($g['reversed_profit'], 2);
            $g['net_profit']        = round($g['net_profit'], 2);
            $g['roi_pct']           = $g['total_invested'] > 0
                ? round(($g['net_profit'] / $g['total_invested']) * 100, 2)
                : 0.0;
            $rows[] = $g;
        }

        return $rows;
    }

    public function getData(Request $request)
    {
        $allRows = $this->buildAggregatedRows($request);

        $uniqueInvoiceIds = collect($allRows)->pluck('invoice_id')->unique();
        $paidInvoicesCount = collect($allRows)->where('invoice_status', 'paid')->pluck('invoice_id')->unique()->count();
        $overdueInvoicesCount = collect($allRows)->where('is_overdue', true)->pluck('invoice_id')->unique()->count();

        $summary = [
            'invoices_count'     => $uniqueInvoiceIds->count(),
            'rows_count'         => count($allRows),
            'total_funded_tasks' => (int) collect($allRows)->sum('funded_tasks_count'),
            'total_invested'     => round((float) collect($allRows)->sum('total_invested'), 2),
            'total_net_profit'   => round((float) collect($allRows)->sum('net_profit'), 2),
            'paid_invoices'      => $paidInvoicesCount,
            'unpaid_invoices'    => max(0, $uniqueInvoiceIds->count() - $paidInvoicesCount),
            'overdue_invoices'   => $overdueInvoicesCount,
        ];

        $perPage = min(100, max(10, (int) $request->query('per_page', 25)));
        $page    = max(1, (int) $request->query('page', 1));
        $total   = count($allRows);
        $lastPage = max(1, (int) ceil($total / $perPage));
        $page    = min($page, $lastPage);
        $offset  = ($page - 1) * $perPage;
        $sliced  = array_slice($allRows, $offset, $perPage);

        return response()->json([
            'status'     => 1,
            'summary'    => $summary,
            'data'       => array_values($sliced),
            'pagination' => [
                'current_page' => $page,
                'last_page'    => $lastPage,
                'per_page'     => $perPage,
                'total'        => $total,
                'from'         => $total > 0 ? $offset + 1 : 0,
                'to'           => min($offset + $perPage, $total),
            ],
        ]);
    }

    public function details(Request $request, $invoiceId)
    {
        $invoice = DB::table('customer_invoices as ci')
            ->join('customers as c', 'c.id', '=', 'ci.customer_id')
            ->where('ci.id', (int) $invoiceId)
            ->whereNull('ci.deleted_at')
            ->where('ci.status', '!=', 'cancelled')
            ->select([
                'ci.*',
                'c.name as customer_name',
                'c.phone as customer_phone',
            ])
            ->first();

        if (!$invoice) {
            return response()->json(['status' => 0, 'message' => 'الفاتورة غير موجودة.'], 404);
        }

        $investorFilterId = $request->filled('investor_id') ? (int) $request->input('investor_id') : null;

        $tasksQuery = DB::table('customer_invoice_items as cii')
            ->join('tasks as t', 't.id', '=', 'cii.task_id')
            ->leftJoin('users as inv', 'inv.id', '=', 't.investor_id')
            ->leftJoin('drivers as d', 'd.id', '=', 't.driver_id')
            ->where('cii.customer_invoice_id', $invoice->id)
            ->whereNotNull('t.investor_id')
            ->select([
                't.id as task_id',
                't.status as task_status',
                't.closed as task_closed',
                't.total_price as task_total_price',
                't.commission as task_commission',
                't.investor_id',
                'inv.name as investor_name',
                'd.name as driver_name',
                't.delivery_number',
                'cii.amount as item_amount',
            ])
            ->orderByDesc('t.id');

        if ($investorFilterId) {
            $tasksQuery->where('t.investor_id', $investorFilterId);
        }

        $taskRows = $tasksQuery->get();
        $taskIds = $taskRows->pluck('task_id')->unique()->values()->all();
        $investorIds = $taskRows->pluck('investor_id')->unique()->values()->all();

        $investMap = [];
        $commMap   = [];

        if (!empty($taskIds) && !empty($investorIds)) {
            $investTx = DB::table('investor_wallet_transactions as iwt')
                ->join('investor_wallets as iw', 'iw.id', '=', 'iwt.investor_wallet_id')
                ->whereIn('iw.user_id', $investorIds)
                ->whereIn('iwt.task_id', $taskIds)
                ->where('iwt.transaction_type', 'debit')
                ->selectRaw("
                    iw.user_id as investor_id,
                    iwt.task_id,
                    SUM(iwt.amount) as debit_sum
                ")
                ->groupBy('iw.user_id', 'iwt.task_id')
                ->get();

            foreach ($investTx as $r) {
                $investMap["{$r->investor_id}_{$r->task_id}"] = (float) $r->debit_sum;
            }

            $commTx = DB::table('user_wallet_transactions as uwt')
                ->join('user_wallets as uw', 'uw.id', '=', 'uwt.user_wallet_id')
                ->whereIn('uw.user_id', $investorIds)
                ->whereIn('uwt.task_id', $taskIds)
                ->selectRaw("
                    uw.user_id as investor_id,
                    uwt.task_id,
                    SUM(CASE WHEN uwt.transaction_type = 'credit' THEN uwt.amount ELSE 0 END) as gross_sum,
                    SUM(CASE WHEN uwt.transaction_type = 'debit' THEN uwt.amount ELSE 0 END) as rev_sum
                ")
                ->groupBy('uw.user_id', 'uwt.task_id')
                ->get();

            foreach ($commTx as $r) {
                $commMap["{$r->investor_id}_{$r->task_id}"] = [
                    'gross' => (float) $r->gross_sum,
                    'rev'   => (float) $r->rev_sum,
                    'net'   => max(0.0, (float) $r->gross_sum - (float) $r->rev_sum),
                ];
            }
        }

        $tasksFormatted = [];
        $seenTaskInv = [];
        $totals = [
            'tasks_count'  => 0,
            'item_amount'  => 0.0,
            'invested'     => 0.0,
            'gross_profit' => 0.0,
            'rev_profit'   => 0.0,
            'net_profit'   => 0.0,
        ];

        foreach ($taskRows as $tr) {
            $tk = "{$tr->investor_id}_{$tr->task_id}";
            $invested = isset($seenTaskInv[$tk]) ? 0.0 : ($investMap[$tk] ?? 0.0);
            $gross    = isset($seenTaskInv[$tk]) ? 0.0 : ($commMap[$tk]['gross'] ?? 0.0);
            $rev      = isset($seenTaskInv[$tk]) ? 0.0 : ($commMap[$tk]['rev'] ?? 0.0);
            $net      = isset($seenTaskInv[$tk]) ? 0.0 : ($commMap[$tk]['net'] ?? 0.0);
            $seenTaskInv[$tk] = true;

            $totals['tasks_count']++;
            $totals['item_amount']  += (float) $tr->item_amount;
            $totals['invested']     += $invested;
            $totals['gross_profit'] += $gross;
            $totals['rev_profit']   += $rev;
            $totals['net_profit']   += $net;

            $tasksFormatted[] = [
                'task_id'         => (int) $tr->task_id,
                'investor_name'   => $tr->investor_name ?: '—',
                'driver_name'     => $tr->driver_name ?: '—',
                'delivery_number' => $tr->delivery_number ?: '—',
                'task_status'     => $tr->task_status,
                'task_closed'     => (bool) $tr->task_closed,
                'item_amount'     => round((float) $tr->item_amount, 2),
                'invested'        => round($invested, 2),
                'gross_profit'    => round($gross, 2),
                'rev_profit'      => round($rev, 2),
                'net_profit'      => round($net, 2),
            ];
        }

        return response()->json([
            'status'  => 1,
            'invoice' => [
                'id'                      => (int) $invoice->id,
                'invoice_number'          => $invoice->invoice_number,
                'accounting_reference_no' => $invoice->accounting_reference_no ?: '—',
                'customer_name'           => $invoice->customer_name,
                'customer_phone'          => $invoice->customer_phone ?: '',
                'status'                  => $invoice->status,
                'status_label'            => self::STATUS_LABELS[$invoice->status] ?? $invoice->status,
                'issue_date'              => $invoice->issue_date ? Carbon::parse($invoice->issue_date)->format('Y-m-d') : '—',
                'due_date'                => $invoice->due_date ? Carbon::parse($invoice->due_date)->format('Y-m-d') : '—',
                'total_amount'            => (float) $invoice->total_amount,
                'paid_amount'             => (float) $invoice->paid_amount,
                'remaining_amount'        => (float) $invoice->remaining_amount,
                'notes'                   => $invoice->notes ?: '',
                'attachment_url'          => $invoice->attachment_file ? asset('storage/' . ltrim(str_replace('storage/', '', $invoice->attachment_file), '/')) : null,
                'receipt_url'             => $invoice->payment_receipt ? asset('storage/' . ltrim(str_replace('storage/', '', $invoice->payment_receipt), '/')) : null,
            ],
            'tasks'  => $tasksFormatted,
            'totals' => array_map(fn($v) => is_float($v) ? round($v, 2) : $v, $totals),
        ]);
    }

    public function export(Request $request)
    {
        $rows = $this->buildAggregatedRows($request);

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('فواتير المستثمرين');

        $sheet->mergeCells('A1:K1');
        $sheet->setCellValue('A1', 'SafeDest لخدمات النقل اللوجستي - تقرير فواتير استثمارات المستثمرين');
        $sheet->getStyle('A1:K1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 14, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(30);

        $headers = [
            'A' => 'رقم الفاتورة',
            'B' => 'الرقم المرجعي',
            'C' => 'المستثمر',
            'D' => 'العميل',
            'E' => 'حالة الفاتورة',
            'F' => 'تاريخ الإصدار',
            'G' => 'تاريخ الاستحقاق',
            'H' => 'المهام المستثمرة / الكلية',
            'I' => 'إجمالي الاستثمار (ر.س)',
            'J' => 'صافي الأرباح (ر.س)',
            'K' => 'العائد (%)',
        ];

        foreach ($headers as $col => $title) {
            $sheet->setCellValue("{$col}3", $title);
        }

        $sheet->getStyle('A3:K3')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '334155']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getRowDimension(3)->setRowHeight(24);

        $rNum = 4;
        foreach ($rows as $i => $r) {
            $sheet->setCellValue("A{$rNum}", $r['invoice_number']);
            $sheet->setCellValue("B{$rNum}", $r['accounting_reference_no']);
            $sheet->setCellValue("C{$rNum}", $r['investor_name']);
            $sheet->setCellValue("D{$rNum}", $r['customer_name']);
            $sheet->setCellValue("E{$rNum}", $r['status_label']);
            $sheet->setCellValue("F{$rNum}", $r['issue_date']);
            $sheet->setCellValue("G{$rNum}", $r['due_date']);
            $sheet->setCellValue("H{$rNum}", "{$r['funded_tasks_count']} / {$r['total_invoice_tasks_count']}");
            $sheet->setCellValue("I{$rNum}", $r['total_invested']);
            $sheet->setCellValue("J{$rNum}", $r['net_profit']);
            $sheet->setCellValue("K{$rNum}", $r['roi_pct'] . '%');

            $bg = ($i % 2 === 0) ? 'FFFFFF' : 'F8FAFC';
            $sheet->getStyle("A{$rNum}:K{$rNum}")->applyFromArray([
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
            ]);
            $rNum++;
        }

        $sheet->getStyle("I4:J" . max(4, $rNum - 1))->getNumberFormat()->setFormatCode('#,##0.00');
        foreach (range('A', 'K') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->freezePane('A4');

        $filename = 'INVESTOR_INVOICES_' . now()->format('Y-m-d_H-i') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control'       => 'max-age=0',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }
}
