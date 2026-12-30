<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Driver;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ComprehensiveTasksReportController extends Controller
{
    public static function statusLabels(): array
    {
        return [
            'advertised'        => __('Task Status: Advertised'),
            'in_progress'       => __('Task Status: In Progress'),
            'assign'            => __('Task Status: Assigned'),
            'started'           => __('Task Status: Started'),
            'in pickup point'   => __('Task Status: In Pickup Point'),
            'loading'           => __('Task Status: Loading'),
            'in the way'        => __('Task Status: In The Way'),
            'in delivery point' => __('Task Status: In Delivery Point'),
            'unloading'         => __('Task Status: Unloading'),
            'invoiced'          => __('Task Status: Invoiced'),
            'completed'         => __('Task Status: Completed'),
        ];
    }

    public static function paymentLabels(): array
    {
        return [
            'paid'      => __('Payment: Paid'),
            'waiting'   => __('Payment: Waiting'),
            'completed' => __('Payment: Completed'),
            'pending'   => __('Payment: Pending'),
        ];
    }

    public function __construct()
    {
        $this->middleware('permission:view_reports');
    }

    public function index()
    {
        $customers       = Customer::orderBy('name')->get(['id', 'name']);
        $drivers         = Driver::orderBy('name')->get(['id', 'name']);
        $investors       = User::where('investor', true)->orderBy('name')->get(['id', 'name']);
        $statuses        = self::statusLabels();
        $paymentStatuses = self::paymentLabels();

        return view('admin.reports.comprehensive-tasks', compact(
            'customers',
            'drivers',
            'investors',
            'statuses',
            'paymentStatuses'
        ));
    }

    protected function buildFilteredQuery(Request $request)
    {
        $query = Task::query()
            ->with([
                'customer:id,name,company_name',
                'driver:id,name,phone,phone_code',
                'investor:id,name',
                'pickup:id,address',
                'delivery:id,address',
                'history' => function ($q) {
                    $q->select(['id', 'task_id', 'action_type', 'description', 'file_path', 'file_type', 'created_at'])
                      ->orderBy('created_at', 'desc');
                },
            ])
            ->whereNotIn('tasks.status', ['canceled', 'refund'])
            ->orderByDesc('tasks.id');

        // 1. حالة التمويل
        $fundingStatus = $request->input('funding_status', 'all');
        if ($fundingStatus === 'funded') {
            $query->whereNotNull('tasks.investor_id');
        } elseif ($fundingStatus === 'not_funded') {
            $query->whereNull('tasks.investor_id');
        }

        // 2. الحالة الحالية (متعدد أو مفرد)
        $statuses = $request->input('statuses', []);
        if (is_string($statuses) && $statuses !== '') {
            $statuses = [$statuses];
        }
        if (is_array($statuses)) {
            $statuses = array_values(array_filter($statuses, fn($s) => is_string($s) && $s !== '' && $s !== 'all'));
            if (!empty($statuses)) {
                $query->whereIn('tasks.status', $statuses);
            }
        }

        // 3. هل دخلت في حالة الفوترة سابقاً في الـ history؟
        $wasInvoiced = $request->input('was_invoiced', 'all');
        if ($wasInvoiced === 'yes') {
            $query->whereHas('history', function ($q) {
                $q->where('action_type', 'invoiced')
                  ->orWhere('description', 'ILIKE', '%invoiced%')
                  ->orWhere('description', 'ILIKE', '%فوترة%');
            });
        } elseif ($wasInvoiced === 'no') {
            $query->whereDoesntHave('history', function ($q) {
                $q->where('action_type', 'invoiced')
                  ->orWhere('description', 'ILIKE', '%invoiced%')
                  ->orWhere('description', 'ILIKE', '%فوترة%');
            });
        }

        // 4. حالة الإغلاق
        $closedStatus = $request->input('closed_status', 'all');
        if ($closedStatus === 'closed') {
            $query->where('tasks.closed', true);
        } elseif ($closedStatus === 'open') {
            $query->where('tasks.closed', false);
        }

        // 5. حالة الدفع
        $paymentStatus = $request->input('payment_status', 'all');
        if (!empty($paymentStatus) && $paymentStatus !== 'all') {
            $query->where('tasks.payment_status', $paymentStatus);
        }

        // 6. العميل / السائق / المستثمر
        if ($request->filled('customer_id') && $request->input('customer_id') !== 'all') {
            $query->where('tasks.customer_id', (int) $request->input('customer_id'));
        }
        if ($request->filled('driver_id') && $request->input('driver_id') !== 'all') {
            $query->where('tasks.driver_id', (int) $request->input('driver_id'));
        }
        if ($request->filled('investor_id') && $request->input('investor_id') !== 'all') {
            $query->where('tasks.investor_id', (int) $request->input('investor_id'));
        }

        // 7. هل تحتوي على مرفقات (مذكرات التوصيل عند الإغلاق أو مرفقات السجل)؟
        $hasAttachments = $request->input('has_attachments', 'all');
        if ($hasAttachments === 'yes') {
            $query->where(function ($q) {
                $q->where(function ($dq) {
                    $dq->whereNotNull('tasks.delivery_note')->where('tasks.delivery_note', '!=', '');
                })->orWhere(function ($dq2) {
                    $dq2->whereNotNull('tasks.delivery_notes')
                        ->whereRaw("tasks.delivery_notes::text NOT IN ('', '[]', 'null')");
                })->orWhereHas('history', function ($hq) {
                    $hq->whereNotNull('file_path')->where('file_path', '!=', '');
                });
            });
        } elseif ($hasAttachments === 'no') {
            $query->where(function ($q) {
                $q->where(function ($dq) {
                    $dq->whereNull('tasks.delivery_note')->orWhere('tasks.delivery_note', '');
                })->where(function ($dq2) {
                    $dq2->whereNull('tasks.delivery_notes')
                        ->orWhereRaw("tasks.delivery_notes::text IN ('', '[]', 'null')");
                })->whereDoesntHave('history', function ($hq) {
                    $hq->whereNotNull('file_path')->where('file_path', '!=', '');
                });
            });
        }

        // 8. نطاق التاريخ (تاريخ الإنشاء)
        if ($request->filled('date_from')) {
            $query->whereDate('tasks.created_at', '>=', $request->input('date_from'));
        }
        if ($request->filled('date_to')) {
            $query->whereDate('tasks.created_at', '<=', $request->input('date_to'));
        }

        // 9. بحث برقم المهمة أو رقم البوليصة
        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                if (is_numeric($search)) {
                    $q->where('tasks.id', (int) $search);
                }
                $q->orWhere('tasks.delivery_number', 'ILIKE', "%{$search}%")
                  ->orWhere('tasks.customer_task_number', 'ILIKE', "%{$search}%");
            });
        }

        return $query;
    }

    protected function formatTaskRow(Task $task): array
    {
        $history = $task->history ?? collect();

        $invoicedEntry = $history->first(function ($h) {
            return $h->action_type === 'invoiced'
                || stripos((string) $h->description, 'invoiced') !== false
                || mb_strpos((string) $h->description, 'فوترة') !== false;
        });

        $attachments = [];
        $seenPaths = [];

        $pushAttachment = function (?string $rawPath, string $sourceLabel, ?string $description = null, string $date = '') use (&$attachments, &$seenPaths) {
            if (empty($rawPath) || !is_string($rawPath)) {
                return;
            }
            $cleanPath = ltrim(str_replace('storage/', '', trim($rawPath)), '/');
            if ($cleanPath === '' || isset($seenPaths[$cleanPath])) {
                return;
            }
            $seenPaths[$cleanPath] = true;
            $attachments[] = [
                'url'         => asset('storage/' . $cleanPath),
                'name'        => basename($cleanPath),
                'action_type' => $sourceLabel,
                'description' => $description ?: $sourceLabel,
                'date'        => $date,
            ];
        };

        // 1. ملفات مذكرة التوصيل المتعددة (tasks.delivery_notes)
        $deliveryNotesRaw = $task->delivery_notes;
        $deliveryNotesList = [];
        if (is_array($deliveryNotesRaw)) {
            $deliveryNotesList = $deliveryNotesRaw;
        } elseif (is_string($deliveryNotesRaw) && trim($deliveryNotesRaw) !== '') {
            $decoded = json_decode($deliveryNotesRaw, true);
            if (is_array($decoded)) {
                $deliveryNotesList = $decoded;
            }
        }
        $closedDateStr = $task->closed_at ? \Carbon\Carbon::parse($task->closed_at)->format('Y-m-d H:i') : '';
        foreach ($deliveryNotesList as $notePath) {
            $pushAttachment(is_string($notePath) ? $notePath : null, __('Delivery Note'), __('Task closure attachment (Delivery Note)'), $closedDateStr);
        }

        // 2. الحقل القديم لمذكرة التوصيل (tasks.delivery_note)
        if (!empty($task->delivery_note)) {
            $pushAttachment((string) $task->delivery_note, __('Delivery Note'), __('Task closure attachment (Delivery Note)'), $closedDateStr);
        }

        // 3. مرفقات السجل (task_histories.file_path)
        foreach ($history as $h) {
            if (!empty($h->file_path)) {
                $pushAttachment(
                    (string) $h->file_path,
                    (string) ($h->action_type ?: __('Attachments')),
                    (string) ($h->description ?: ''),
                    $h->created_at ? $h->created_at->format('Y-m-d H:i') : ''
                );
            }
        }

        $statusLabels  = self::statusLabels();
        $paymentLabels = self::paymentLabels();
        $statusLabel   = $statusLabels[$task->status] ?? $task->status;
        $payLabel      = $paymentLabels[$task->payment_status] ?? ($task->payment_status ?: '—');

        return [
            'id'                      => $task->id,
            'created_at'              => $task->created_at ? $task->created_at->format('Y-m-d H:i') : '—',
            'status'                  => $task->status,
            'status_label'            => $statusLabel,
            'customer_name'           => $task->customer?->company_name ?: ($task->customer?->name ?? '—'),
            'driver_name'             => $task->driver?->name ?? __('Unassigned'),
            'driver_phone'            => $task->driver ? trim(($task->driver->phone_code ? $task->driver->phone_code . ' ' : '') . ($task->driver->phone ?? '')) : '',
            'is_funded'               => !empty($task->investor_id),
            'investor_name'           => $task->investor?->name ?? null,
            'investor_payment_status' => $task->investor_payment_status ?: '—',
            'was_invoiced'            => (bool) $invoicedEntry,
            'invoiced_at'             => $invoicedEntry?->created_at ? $invoicedEntry->created_at->format('Y-m-d H:i') : null,
            'closed'                  => (bool) $task->closed,
            'closed_at'               => $task->closed_at ? \Carbon\Carbon::parse($task->closed_at)->format('Y-m-d H:i') : null,
            'delivery_number'         => $task->delivery_number ?: ($task->customer_task_number ?: '—'),
            'payment_status'          => $task->payment_status,
            'payment_label'           => $payLabel,
            'total_price'             => (float) ($task->total_price ?? 0),
            'commission'              => (float) ($task->commission ?? 0),
            'pickup_address'          => $task->pickup?->address ?? '—',
            'delivery_address'        => $task->delivery?->address ?? '—',
            'attachments'             => $attachments,
            'attachments_count'       => count($attachments),
        ];
    }

    protected function calculateSummary($baseQuery): array
    {
        $statsQuery = (clone $baseQuery)->reorder()->setEagerLoads([]);

        $totalTasks  = (clone $statsQuery)->count();
        $fundedCount = (clone $statsQuery)->whereNotNull('tasks.investor_id')->count();
        $closedCount = (clone $statsQuery)->where('tasks.closed', true)->count();
        $invoicedHistoryCount = (clone $statsQuery)->whereHas('history', function ($q) {
            $q->where('action_type', 'invoiced')
              ->orWhere('description', 'ILIKE', '%invoiced%')
              ->orWhere('description', 'ILIKE', '%فوترة%');
        })->count();
        $totalPrice      = (float) (clone $statsQuery)->sum('tasks.total_price');
        $totalCommission = (float) (clone $statsQuery)->sum('tasks.commission');

        return [
            'total_tasks'            => $totalTasks,
            'funded_count'           => $fundedCount,
            'not_funded_count'       => max(0, $totalTasks - $fundedCount),
            'closed_count'           => $closedCount,
            'open_count'             => max(0, $totalTasks - $closedCount),
            'invoiced_history_count' => $invoicedHistoryCount,
            'total_price'            => round($totalPrice, 2),
            'total_commission'       => round($totalCommission, 2),
        ];
    }

    public function preview(Request $request)
    {
        $perPage = min(100, max(10, (int) $request->input('per_page', 25)));
        $baseQuery = $this->buildFilteredQuery($request);

        $summary = $this->calculateSummary($baseQuery);
        $paginated = $baseQuery->paginate($perPage, ['*'], 'page', max(1, (int) $request->input('page', 1)));

        $rows = $paginated->getCollection()->map(fn($t) => $this->formatTaskRow($t))->values();

        return response()->json([
            'success'    => true,
            'summary'    => $summary,
            'data'       => $rows,
            'pagination' => [
                'current_page' => $paginated->currentPage(),
                'last_page'    => $paginated->lastPage(),
                'per_page'     => $paginated->perPage(),
                'total'        => $paginated->total(),
                'from'         => $paginated->firstItem() ?? 0,
                'to'           => $paginated->lastItem() ?? 0,
            ],
        ]);
    }

    public function export(Request $request)
    {
        $baseQuery = $this->buildFilteredQuery($request);
        $summary   = $this->calculateSummary($baseQuery);
        $tasks     = $baseQuery->get();

        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setRightToLeft(true);
        $sheet->setTitle('تقرير المهام الشامل');

        // Title Banner
        $sheet->mergeCells('A1:P1');
        $sheet->setCellValue('A1', 'SafeDest لخدمات النقل اللوجستي - تقرير المهام الشامل');
        $sheet->getStyle('A1:P1')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 15, 'color' => ['rgb' => 'FFFFFF']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '1E293B']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(32);

        // Summary Row
        $sheet->mergeCells('A2:P2');
        $summaryText = sprintf(
            'تاريخ التقرير: %s | إجمالي المهام: %d | الممولة: %d | غير الممولة: %d | المغلقة: %d | دخلت الفوترة سابقاً: %d | إجمالي السعر: %s ر.س | إجمالي العمولة: %s ر.س',
            now()->format('Y-m-d H:i'),
            $summary['total_tasks'],
            $summary['funded_count'],
            $summary['not_funded_count'],
            $summary['closed_count'],
            $summary['invoiced_history_count'],
            number_format($summary['total_price'], 2),
            number_format($summary['total_commission'], 2)
        );
        $sheet->setCellValue('A2', $summaryText);
        $sheet->getStyle('A2:P2')->applyFromArray([
            'font'      => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '0F172A']],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
        ]);
        $sheet->getRowDimension(2)->setRowHeight(24);

        $headers = [
            'A' => 'رقم المهمة',
            'B' => 'تاريخ الإنشاء',
            'C' => 'الحالة الحالية',
            'D' => 'العميل',
            'E' => 'السائق',
            'F' => 'حالة التمويل',
            'G' => 'المستثمر',
            'H' => 'دخلت الفوترة سابقاً؟',
            'I' => 'تاريخ دخول الفوترة',
            'J' => 'حالة الإغلاق',
            'K' => 'تاريخ الإغلاق',
            'L' => 'رقم البوليصة / التسليم',
            'M' => 'حالة الدفع',
            'N' => 'السعر الإجمالي',
            'O' => 'عمولة المنصة',
            'P' => 'عدد المرفقات / الروابط',
        ];

        foreach ($headers as $col => $title) {
            $sheet->setCellValue("{$col}4", $title);
        }

        $sheet->getStyle('A4:P4')->applyFromArray([
            'font'      => ['bold' => true, 'color' => ['rgb' => 'FFFFFF'], 'size' => 10],
            'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '334155']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
            'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
        ]);
        $sheet->getRowDimension(4)->setRowHeight(24);

        $rowNum = 5;
        foreach ($tasks as $idx => $task) {
            $r = $this->formatTaskRow($task);
            $attLinks = collect($r['attachments'])->pluck('url')->implode("\n");

            $sheet->setCellValue("A{$rowNum}", '#' . $r['id']);
            $sheet->setCellValue("B{$rowNum}", $r['created_at']);
            $sheet->setCellValue("C{$rowNum}", $r['status_label']);
            $sheet->setCellValue("D{$rowNum}", $r['customer_name']);
            $sheet->setCellValue("E{$rowNum}", $r['driver_name']);
            $sheet->setCellValue("F{$rowNum}", $r['is_funded'] ? 'ممولة' : 'غير ممولة');
            $sheet->setCellValue("G{$rowNum}", $r['investor_name'] ?: '—');
            $sheet->setCellValue("H{$rowNum}", $r['was_invoiced'] ? 'نعم' : 'لا');
            $sheet->setCellValue("I{$rowNum}", $r['invoiced_at'] ?: '—');
            $sheet->setCellValue("J{$rowNum}", $r['closed'] ? 'مغلقة' : 'مفتوحة');
            $sheet->setCellValue("K{$rowNum}", $r['closed_at'] ?: '—');
            $sheet->setCellValue("L{$rowNum}", $r['delivery_number']);
            $sheet->setCellValue("M{$rowNum}", $r['payment_label']);
            $sheet->setCellValue("N{$rowNum}", $r['total_price']);
            $sheet->setCellValue("O{$rowNum}", $r['commission']);
            $sheet->setCellValue("P{$rowNum}", $r['attachments_count'] > 0 ? ($r['attachments_count'] . " مرفق:\n" . $attLinks) : 'لا يوجد');

            $bg = ($idx % 2 === 0) ? 'FFFFFF' : 'F8FAFC';
            $sheet->getStyle("A{$rowNum}:P{$rowNum}")->applyFromArray([
                'fill'      => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => $bg]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                'borders'   => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'E2E8F0']]],
            ]);
            $rowNum++;
        }

        $sheet->getStyle("N5:O" . max(5, $rowNum - 1))->getNumberFormat()->setFormatCode('#,##0.00');

        foreach (range('A', 'O') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getColumnDimension('P')->setWidth(45);
        $sheet->freezePane('A5');

        $filename = 'COMPREHENSIVE_TASKS_REPORT_' . now()->format('Y-m-d_H-i') . '.xlsx';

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
