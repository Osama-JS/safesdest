<?php

namespace App\Exports;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithEvents;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\Events\AfterSheet;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Color;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class CustomerInvoicesExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    protected Collection $invoices;
    protected array $stats;
    protected array $filters;

    public function __construct(Collection $invoices, array $stats, array $filters = [])
    {
        $this->invoices = $invoices;
        $this->stats = $stats;
        $this->filters = $filters;
    }

    public function collection(): Collection
    {
        $today = Carbon::today();
        $seq = 1;

        return $this->invoices->map(function ($inv) use ($today, &$seq) {
            $statusLabel = match ($inv->status) {
                'unpaid'    => 'بانتظار الاعتماد',
                'approved'  => 'معتمدة (بانتظار السداد)',
                'paid'      => 'مسددة ومقفلة',
                'cancelled' => 'ملغاة',
                default     => $inv->status ?? '-',
            };

            $maturityLabel = '-';
            if ($inv->status === 'paid') {
                $maturityLabel = 'مسددة ومقفلة';
            } elseif ($inv->status === 'cancelled') {
                $maturityLabel = 'ملغاة';
            } elseif ($inv->due_date) {
                $dueDate = Carbon::parse($inv->due_date)->startOfDay();
                $diffDays = (int) $today->diffInDays($dueDate, false);
                if ($diffDays < 0) {
                    $maturityLabel = 'متأخرة (' . abs($diffDays) . ' يوم)';
                } elseif ($diffDays === 0) {
                    $maturityLabel = 'تستحق اليوم';
                } elseif ($diffDays <= 7) {
                    $maturityLabel = 'تستحق قريباً (خلال ' . $diffDays . ' يوم)';
                } else {
                    $maturityLabel = 'لم تستحق بعد (متبقي ' . $diffDays . ' يوم)';
                }
            }

            $creatorName = $inv->creator?->name ?? '-';
            $approverName = $inv->approver?->name ?? null;
            $auditText = 'المنشئ: ' . $creatorName;
            if ($approverName) {
                $approvedAt = $inv->approved_at ? Carbon::parse($inv->approved_at)->format('Y-m-d H:i') : '';
                $auditText .= "\nالمعتمد: " . $approverName . ($approvedAt ? " ({$approvedAt})" : '');
            }

            return [
                $seq++,
                $inv->invoice_number ?? '-',
                $inv->accounting_reference_no ?: '-',
                $inv->customer?->name ?? '-',
                $inv->customer?->phone ?? '-',
                $inv->issue_date ? Carbon::parse($inv->issue_date)->format('Y-m-d') : '-',
                $inv->due_date ? Carbon::parse($inv->due_date)->format('Y-m-d') : '-',
                $maturityLabel,
                (int) ($inv->items_count ?? $inv->items?->count() ?? 0),
                round((float) ($inv->total_amount ?? 0), 2),
                round((float) ($inv->paid_amount ?? 0), 2),
                round((float) ($inv->remaining_amount ?? 0), 2),
                $statusLabel,
                $inv->payment_date ? Carbon::parse($inv->payment_date)->format('Y-m-d H:i') : '-',
                $auditText,
                $inv->notes ?: '-',
            ];
        });
    }

    public function headings(): array
    {
        return [
            'م',
            'رقم الفاتورة',
            'المرجع المحاسبي',
            'اسم العميل',
            'هاتف العميل',
            'تاريخ الإصدار',
            'تاريخ الاستحقاق',
            'حالة الاستحقاق',
            'عدد البنود',
            'إجمالي الفاتورة (SAR)',
            'المبلغ المسدد (SAR)',
            'المبلغ المتبقي (SAR)',
            'الحالة المحاسبية',
            'تاريخ السداد',
            'المنشئ / المعتمد',
            'ملاحظات',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 7,   // م
            'B' => 18,  // رقم الفاتورة
            'C' => 18,  // المرجع المحاسبي
            'D' => 26,  // اسم العميل
            'E' => 16,  // هاتف العميل
            'F' => 14,  // تاريخ الإصدار
            'G' => 14,  // تاريخ الاستحقاق
            'H' => 24,  // حالة الاستحقاق
            'I' => 12,  // عدد البنود
            'J' => 20,  // إجمالي الفاتورة
            'K' => 20,  // المبلغ المسدد
            'L' => 20,  // المبلغ المتبقي
            'M' => 22,  // الحالة المحاسبية
            'N' => 18,  // تاريخ السداد
            'O' => 28,  // المنشئ / المعتمد
            'P' => 30,  // ملاحظات
        ];
    }

    public function title(): string
    {
        return 'فواتير العملاء المحاسبية';
    }

    public function styles(Worksheet $sheet)
    {
        $lastCol = Coordinate::stringFromColumnIndex(16); // P
        $tableHeaderRow = 8;
        $dataCount = $this->invoices->count();
        $lastDataRow = $tableHeaderRow + max(1, $dataCount);

        return [
            $tableHeaderRow => [
                'font' => [
                    'bold' => true,
                    'size' => 11,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => '1E293B'], // Dark Navy Slate
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ],
            "A{$tableHeaderRow}:{$lastCol}{$lastDataRow}" => [
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color' => ['rgb' => 'CBD5E1'],
                    ],
                ],
                'alignment' => [
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                    'vertical' => Alignment::VERTICAL_CENTER,
                    'wrapText' => true,
                ],
            ],
        ];
    }

    public function registerEvents(): array
    {
        return [
            AfterSheet::class => function (AfterSheet $event) {
                $sheet = $event->sheet->getDelegate();
                $sheet->setRightToLeft(true);

                $lastCol = 'P';
                $stats = $this->stats;

                // Insert 7 rows above the table headings (headings land on Row 8)
                $sheet->insertNewRowBefore(1, 7);

                // Row 1: System / Company Name
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->setCellValue('A1', 'SafeDest لخدمات النقل اللوجستي');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new Color('2C3E50'));
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(1)->setRowHeight(28);

                // Row 2: Report Title
                $sheet->mergeCells("A2:{$lastCol}2");
                $sheet->setCellValue('A2', 'تقرير فواتير ديون العملاء المحاسبية (Customer Accounting Invoices Report)');
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(13)->setColor(new Color('4A5568'));
                $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(2)->setRowHeight(22);

                // Row 3: Generation Date & Active Filters
                $sheet->mergeCells("A3:{$lastCol}3");
                $metaParts = ['تاريخ وتوقيت التوليد: ' . now()->format('Y-m-d H:i:s')];
                if (!empty($this->filters['customer_name'])) {
                    $metaParts[] = 'العميل: ' . $this->filters['customer_name'];
                }
                if (!empty($this->filters['status_label'])) {
                    $metaParts[] = 'الحالة المحاسبية: ' . $this->filters['status_label'];
                }
                if (!empty($this->filters['due_status_label'])) {
                    $metaParts[] = 'حالة الاستحقاق: ' . $this->filters['due_status_label'];
                }
                if (!empty($this->filters['due_date_from']) || !empty($this->filters['due_date_to'])) {
                    $metaParts[] = 'تاريخ الاستحقاق: من ' . ($this->filters['due_date_from'] ?: '—') . ' إلى ' . ($this->filters['due_date_to'] ?: '—');
                }
                if (!empty($this->filters['search'])) {
                    $metaParts[] = 'بحث: ' . $this->filters['search'];
                }
                $sheet->setCellValue('A3', implode('  |  ', $metaParts));
                $sheet->getStyle('A3')->getFont()->setSize(10)->setColor(new Color('718096'));
                $sheet->getStyle('A3')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(3)->setRowHeight(18);
                $sheet->getRowDimension(4)->setRowHeight(8);

                // Rows 5-6: KPI Summary Block (8 merged KPI pairs across A-P)
                $totalAmount = (float) ($stats['total_amount'] ?? 0);
                $totalPaid   = (float) ($stats['total_paid'] ?? 0);
                $collectionRate = $totalAmount > 0 ? round(($totalPaid / $totalAmount) * 100, 1) : 0;

                $kpis = [
                    ['A', 'B', 'إجمالي الفواتير الفعالة', ($stats['total_count'] ?? 0) . ' فاتورة (' . number_format($totalAmount, 2) . ' SAR)', '1E293B'],
                    ['C', 'D', 'إجمالي المبالغ المسددة', ($stats['paid_approved_count'] ?? 0) . ' مقفلة (' . number_format($totalPaid, 2) . ' SAR)', '15803D'],
                    ['E', 'F', 'إجمالي المبالغ المتبقية', ($stats['remaining_count'] ?? 0) . ' فاتورة (' . number_format($stats['total_remaining'] ?? 0, 2) . ' SAR)', '0369A1'],
                    ['G', 'H', 'الفواتير المتأخرة', ($stats['overdue_count'] ?? 0) . ' فاتورة (' . number_format($stats['overdue_amount'] ?? 0, 2) . ' SAR)', 'B91C1C'],
                    ['I', 'J', 'على وشك الاستحقاق (7 أيام)', ($stats['expiring_soon_count'] ?? 0) . ' فاتورة (' . number_format($stats['expiring_soon_amount'] ?? 0, 2) . ' SAR)', 'B45309'],
                    ['K', 'L', 'معتمدة / بانتظار الاعتماد', 'معتمدة: ' . ($stats['approved_count'] ?? 0) . ' | بانتظار: ' . ($stats['unpaid_count'] ?? 0), '4338CA'],
                    ['M', 'N', 'الفواتير الملغاة (مستبعدة)', ($stats['cancelled_count'] ?? 0) . ' فاتورة (' . number_format($stats['cancelled_amount'] ?? 0, 2) . ' SAR)', '64748B'],
                    ['O', 'P', 'نسبة التحصيل', $collectionRate . '%', '0F766E'],
                ];

                foreach ($kpis as [$startCol, $endCol, $label, $value, $valColor]) {
                    $sheet->mergeCells("{$startCol}5:{$endCol}5");
                    $sheet->mergeCells("{$startCol}6:{$endCol}6");
                    $sheet->setCellValue("{$startCol}5", $label);
                    $sheet->setCellValue("{$startCol}6", $value);
                    $sheet->getStyle("{$startCol}6:{$endCol}6")->getFont()->setBold(true)->setSize(10)->setColor(new Color($valColor));
                }

                $sheet->getStyle("A5:{$lastCol}5")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 10, 'color' => ['rgb' => '475569']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'F1F5F9']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                ]);
                $sheet->getStyle("A6:{$lastCol}6")->applyFromArray([
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFFFFF']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER, 'wrapText' => true],
                ]);
                $sheet->getStyle("A5:{$lastCol}6")->applyFromArray([
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['rgb' => 'CBD5E1']]],
                ]);

                $sheet->getRowDimension(5)->setRowHeight(22);
                $sheet->getRowDimension(6)->setRowHeight(24);
                $sheet->getRowDimension(7)->setRowHeight(8);
                $sheet->getRowDimension(8)->setRowHeight(26);

                // Format data rows (starting at Row 9)
                $dataCount = $this->invoices->count();
                $startDataRow = 9;
                $endDataRow = $startDataRow + $dataCount - 1;

                if ($dataCount > 0) {
                    // Number formatting for currency columns (J, K, L)
                    $sheet->getStyle("J{$startDataRow}:L{$endDataRow}")->getNumberFormat()->setFormatCode('#,##0.00');

                    // Ensure phone numbers (E) and invoice/ref numbers (B, C) stay explicit strings
                    foreach ($this->invoices->values() as $idx => $inv) {
                        $rowNum = $startDataRow + $idx;

                        if ($inv->customer?->phone) {
                            $sheet->setCellValueExplicit("E{$rowNum}", (string) $inv->customer->phone, DataType::TYPE_STRING);
                        }

                        // Subtle zebra striping
                        if ($idx % 2 === 1) {
                            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }

                        // Status cell highlight (Column M)
                        $statusBg = match ($inv->status) {
                            'paid'      => 'DCFCE7',
                            'approved'  => 'DBEAFE',
                            'unpaid'    => 'FEF3C7',
                            'cancelled' => 'F1F5F9',
                            default     => null,
                        };
                        if ($statusBg) {
                            $sheet->getStyle("M{$rowNum}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB($statusBg);
                        }

                        // Overdue maturity highlight (Column H)
                        if ($inv->is_overdue) {
                            $sheet->getStyle("H{$rowNum}")->applyFromArray([
                                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FEE2E2']],
                                'font' => ['bold' => true, 'color' => ['rgb' => 'B91C1C']],
                            ]);
                        }
                    }
                }

                // Append Totals Summary Row at the bottom
                $totalsRow = ($dataCount > 0 ? $endDataRow : $startDataRow) + 1;
                $totalItems = $this->invoices->where('status', '!=', 'cancelled')->sum(fn($i) => (int) ($i->items_count ?? $i->items?->count() ?? 0));

                $sheet->mergeCells("A{$totalsRow}:H{$totalsRow}");
                $sheet->setCellValue("A{$totalsRow}", 'الإجمالي العام (الفواتير الفعالة - باستثناء الملغاة) — عدد الفواتير الفعالة: ' . ($stats['total_count'] ?? 0) . ' | الملغاة: ' . ($stats['cancelled_count'] ?? 0));
                $sheet->setCellValue("I{$totalsRow}", $totalItems);
                $sheet->setCellValue("J{$totalsRow}", round((float) ($stats['total_amount'] ?? 0), 2));
                $sheet->setCellValue("K{$totalsRow}", round((float) ($stats['total_paid'] ?? 0), 2));
                $sheet->setCellValue("L{$totalsRow}", round((float) ($stats['total_remaining'] ?? 0), 2));
                $sheet->mergeCells("M{$totalsRow}:{$lastCol}{$totalsRow}");
                $sheet->setCellValue("M{$totalsRow}", 'نسبة التحصيل: ' . $collectionRate . '%');

                $sheet->getStyle("J{$totalsRow}:L{$totalsRow}")->getNumberFormat()->setFormatCode('#,##0.00');
                $sheet->getStyle("A{$totalsRow}:{$lastCol}{$totalsRow}")->applyFromArray([
                    'font' => ['bold' => true, 'size' => 11, 'color' => ['rgb' => '0F172A']],
                    'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E2E8F0']],
                    'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                    'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_MEDIUM, 'color' => ['rgb' => '94A3B8']]],
                ]);
                $sheet->getRowDimension($totalsRow)->setRowHeight(26);

                // Freeze header pane
                $sheet->freezePane('A9');
            },
        ];
    }
}
