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

class PayoutRequestsExport implements FromCollection, WithHeadings, WithStyles, WithColumnWidths, WithTitle, WithEvents
{
    protected Collection $payouts;
    protected string $section; // 'drivers', 'teams', 'investors', 'users'
    protected array $stats;
    protected array $filters;

    public function __construct(Collection $payouts, string $section, array $stats, array $filters = [])
    {
        $this->payouts = $payouts;
        $this->section = $section;
        $this->stats = $stats;
        $this->filters = $filters;
    }

    protected function getEntityColumnHeader(): string
    {
        return match ($this->section) {
            'drivers'   => 'السائق',
            'teams'     => 'الفريق',
            'investors' => 'المستثمر',
            'users'     => 'المستخدم',
            default     => 'الجهة',
        };
    }

    protected function getReportTitle(): string
    {
        return match ($this->section) {
            'drivers'   => 'تقرير طلبات الدفع عبر HyperPay Payout - السائقين (Drivers Payout Requests)',
            'teams'     => 'تقرير طلبات الدفع عبر HyperPay Payout - الفرق (Teams Payout Requests)',
            'investors' => 'تقرير طلبات الدفع عبر HyperPay Payout - المستثمرين (Investors Payout Requests)',
            'users'     => 'تقرير طلبات الدفع عبر HyperPay Payout - المستخدمين (Users Payout Requests)',
            default     => 'تقرير طلبات الدفع عبر HyperPay Payout',
        };
    }

    public function title(): string
    {
        return match ($this->section) {
            'drivers'   => 'طلبات دفع السائقين',
            'teams'     => 'طلبات دفع الفرق',
            'investors' => 'طلبات دفع المستثمرين',
            'users'     => 'طلبات دفع المستخدمين',
            default     => 'طلبات الدفع',
        };
    }

    public function collection(): Collection
    {
        $seq = 1;

        return $this->payouts->map(function ($payout) use (&$seq) {
            $details = is_array($payout->transaction_details) ? $payout->transaction_details : [];

            // Resolve entity name, phone, and fallback bank details based on section
            $entityName = '-';
            $entityPhone = '-';
            $fallbackBeneficiary = '-';
            $fallbackIban = '-';
            $fallbackBank = '-';

            if ($this->section === 'drivers') {
                $entityName = $payout->driver ? ($payout->driver->name . ' (#' . $payout->driver->id . ')') : '-';
                $entityPhone = $payout->driver?->mobile_number ?? $payout->driver?->phone ?? '-';
                $fallbackBeneficiary = $payout->driver?->beneficiary_name ?? '-';
                $fallbackIban = $payout->driver?->iban_number ?? '-';
                $fallbackBank = $payout->driver?->bank_name ?? '-';
            } elseif ($this->section === 'teams') {
                $entityName = $payout->team ? ($payout->team->name . ' (#' . $payout->team->id . ')') : '-';
                $entityPhone = $payout->team?->phone ?? '-';
                $fallbackBeneficiary = $payout->team?->beneficiary_name ?? '-';
                $fallbackIban = $payout->team?->iban_number ?? '-';
                $fallbackBank = $payout->team?->bank_name ?? '-';
            } else {
                // investors & users
                $entityName = $payout->user ? ($payout->user->name . ' (#' . $payout->user->id . ')') : '-';
                $entityPhone = $payout->user?->phone ?? '-';
                $fallbackBeneficiary = $payout->user?->beneficiary_name ?? '-';
                $fallbackIban = $payout->user?->iban_number ?? '-';
                $fallbackBank = $payout->user?->bank_name ?? '-';
            }

            $beneficiaryName = $details['beneficiary_name'] ?? $fallbackBeneficiary;
            $iban = $details['iban'] ?? $fallbackIban;
            $bankName = $details['bank_name'] ?? $fallbackBank;

            $statusLabel = match ($payout->status) {
                'pending_approval' => 'بانتظار المصادقة',
                'pending', 'processing' => 'قيد المعالجة بالبنك',
                'completed' => 'مكتمل بنجاح',
                'rejected'  => 'مرفوض',
                'failed'    => 'فشل التحويل',
                default     => $payout->status ?? '-',
            };

            $decisionInfo = '-';
            if (in_array($payout->status, ['completed', 'processing', 'pending', 'failed']) && $payout->approver) {
                $at = $payout->approved_at ? Carbon::parse($payout->approved_at)->format('Y-m-d H:i') : '';
                $decisionInfo = 'معتمد: ' . $payout->approver->name . ($at ? "\n({$at})" : '');
            } elseif ($payout->status === 'rejected' && $payout->rejector) {
                $at = $payout->rejected_at ? Carbon::parse($payout->rejected_at)->format('Y-m-d H:i') : '';
                $decisionInfo = 'رافض: ' . $payout->rejector->name . ($at ? "\n({$at})" : '');
            }

            $notesParts = [];
            if (!empty($details['description'])) {
                $notesParts[] = $details['description'];
            }
            if (!empty($payout->rejection_reason)) {
                $notesParts[] = 'سبب الرفض: ' . $payout->rejection_reason;
            }
            if (!empty($payout->failure_reason)) {
                $notesParts[] = 'سبب الفشل: ' . $payout->failure_reason;
            }
            $notes = !empty($notesParts) ? implode(' | ', $notesParts) : '-';

            return [
                $seq++,
                '#' . $payout->id,
                $payout->reference_id ?? '-',
                $payout->payout_id ?: '-',
                $entityName,
                $entityPhone ?: '-',
                $payout->payout_type_name ?? ($payout->payout_type ?: '-'),
                round((float) ($payout->amount ?? 0), 2),
                $beneficiaryName ?: '-',
                $iban ?: '-',
                $bankName ?: '-',
                $statusLabel,
                $payout->creator?->name ?? '-',
                $decisionInfo,
                $payout->created_at ? Carbon::parse($payout->created_at)->format('Y-m-d H:i') : '-',
                $notes,
            ];
        });
    }

    public function headings(): array
    {
        return [
            'م',
            'المعرف',
            'رقم المرجع (Reference ID)',
            'رقم العملية (HyperPay ID)',
            $this->getEntityColumnHeader(),
            'رقم الجوال',
            'نوع الدفعة',
            'المبلغ (SAR)',
            'اسم المستفيد البنكي',
            'رقم الآيبان (IBAN)',
            'البنك',
            'حالة الطلب',
            'منشئ الطلب',
            'المعتمد / الرافض',
            'تاريخ الإنشاء',
            'ملاحظات / سبب الفشل أو الرفض',
        ];
    }

    public function columnWidths(): array
    {
        return [
            'A' => 7,   // م
            'B' => 10,  // المعرف
            'C' => 24,  // رقم المرجع
            'D' => 26,  // رقم العملية HyperPay
            'E' => 26,  // الجهة
            'F' => 16,  // رقم الجوال
            'G' => 24,  // نوع الدفعة
            'H' => 18,  // المبلغ
            'I' => 24,  // اسم المستفيد
            'J' => 28,  // الآيبان
            'K' => 18,  // البنك
            'L' => 20,  // الحالة
            'M' => 18,  // منشئ الطلب
            'N' => 24,  // المعتمد / الرافض
            'O' => 18,  // تاريخ الإنشاء
            'P' => 36,  // الملاحظات / السبب
        ];
    }

    public function styles(Worksheet $sheet)
    {
        $lastCol = Coordinate::stringFromColumnIndex(16); // P
        $tableHeaderRow = 8;
        $dataCount = $this->payouts->count();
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

                // Insert 7 rows above table header (headings land on Row 8)
                $sheet->insertNewRowBefore(1, 7);

                // Row 1: Company / System Name
                $sheet->mergeCells("A1:{$lastCol}1");
                $sheet->setCellValue('A1', 'SafeDest لخدمات النقل اللوجستي');
                $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16)->setColor(new Color('2C3E50'));
                $sheet->getStyle('A1')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(1)->setRowHeight(28);

                // Row 2: Report Title
                $sheet->mergeCells("A2:{$lastCol}2");
                $sheet->setCellValue('A2', $this->getReportTitle());
                $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(13)->setColor(new Color('4A5568'));
                $sheet->getStyle('A2')->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER)->setVertical(Alignment::VERTICAL_CENTER);
                $sheet->getRowDimension(2)->setRowHeight(22);

                // Row 3: Generation Date & Active Filters
                $sheet->mergeCells("A3:{$lastCol}3");
                $metaParts = ['تاريخ وتوقيت التوليد: ' . now()->format('Y-m-d H:i:s')];
                if (!empty($this->filters['status_label'])) {
                    $metaParts[] = 'الحالة: ' . $this->filters['status_label'];
                }
                if (!empty($this->filters['type_label'])) {
                    $metaParts[] = 'نوع العملية: ' . $this->filters['type_label'];
                }
                if (!empty($this->filters['entity_name'])) {
                    $metaParts[] = $this->getEntityColumnHeader() . ': ' . $this->filters['entity_name'];
                }
                if (!empty($this->filters['from_date']) || !empty($this->filters['to_date'])) {
                    $metaParts[] = 'الفترة: من ' . ($this->filters['from_date'] ?: '—') . ' إلى ' . ($this->filters['to_date'] ?: '—');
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
                $executedCount = ($stats['completed_count'] ?? 0) + ($stats['failed_count'] ?? 0);
                $successRate = $executedCount > 0 ? round((($stats['completed_count'] ?? 0) / $executedCount) * 100, 1) : 0;
                $avgCompleted = ($stats['completed_count'] ?? 0) > 0
                    ? ((float) ($stats['completed_amount'] ?? 0) / (int) $stats['completed_count'])
                    : 0;

                $kpis = [
                    ['A', 'B', 'إجمالي الطلبات والمبالغ', ($stats['total_count'] ?? 0) . ' طلب (' . number_format($stats['total_amount'] ?? 0, 2) . ' SAR)', '1E293B'],
                    ['C', 'D', 'مكتملة ومحولة بنجاح', ($stats['completed_count'] ?? 0) . ' طلب (' . number_format($stats['completed_amount'] ?? 0, 2) . ' SAR)', '15803D'],
                    ['E', 'F', 'بانتظار المصادقة', ($stats['pending_approval_count'] ?? 0) . ' طلب (' . number_format($stats['pending_approval_amount'] ?? 0, 2) . ' SAR)', 'B45309'],
                    ['G', 'H', 'قيد المعالجة بالبنك', ($stats['processing_count'] ?? 0) . ' طلب (' . number_format($stats['processing_amount'] ?? 0, 2) . ' SAR)', '0369A1'],
                    ['I', 'J', 'الطلبات المرفوضة', ($stats['rejected_count'] ?? 0) . ' طلب (' . number_format($stats['rejected_amount'] ?? 0, 2) . ' SAR)', 'B91C1C'],
                    ['K', 'L', 'الطلبات الفاشلة', ($stats['failed_count'] ?? 0) . ' طلب (' . number_format($stats['failed_amount'] ?? 0, 2) . ' SAR)', '64748B'],
                    ['M', 'N', 'نسبة نجاح التحويل', $successRate . '%', '0F766E'],
                    ['O', 'P', 'متوسط الحوالة الناجحة', number_format($avgCompleted, 2) . ' SAR', '4338CA'],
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
                $dataCount = $this->payouts->count();
                $startDataRow = 9;
                $endDataRow = $startDataRow + $dataCount - 1;

                if ($dataCount > 0) {
                    // Number formatting for Amount column (H)
                    $sheet->getStyle("H{$startDataRow}:H{$endDataRow}")->getNumberFormat()->setFormatCode('#,##0.00');

                    foreach ($this->payouts->values() as $idx => $payout) {
                        $rowNum = $startDataRow + $idx;
                        $details = is_array($payout->transaction_details) ? $payout->transaction_details : [];

                        // Force IBAN (J) & Phone (F) as explicit strings
                        $ibanVal = $details['iban']
                            ?? ($this->section === 'drivers' ? $payout->driver?->iban_number : ($this->section === 'teams' ? $payout->team?->iban_number : $payout->user?->iban_number));
                        if ($ibanVal) {
                            $sheet->setCellValueExplicit("J{$rowNum}", (string) $ibanVal, DataType::TYPE_STRING);
                        }

                        $phoneVal = $this->section === 'drivers'
                            ? ($payout->driver?->mobile_number ?? $payout->driver?->phone)
                            : ($this->section === 'teams' ? $payout->team?->phone : $payout->user?->phone);
                        if ($phoneVal) {
                            $sheet->setCellValueExplicit("F{$rowNum}", (string) $phoneVal, DataType::TYPE_STRING);
                        }

                        // Subtle zebra striping
                        if ($idx % 2 === 1) {
                            $sheet->getStyle("A{$rowNum}:{$lastCol}{$rowNum}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB('F8FAFC');
                        }

                        // Status cell highlight (Column L)
                        $statusBg = match ($payout->status) {
                            'completed'        => 'DCFCE7',
                            'pending_approval' => 'FEF3C7',
                            'pending', 'processing' => 'DBEAFE',
                            'rejected'         => 'FEE2E2',
                            'failed'           => 'F1F5F9',
                            default            => null,
                        };
                        if ($statusBg) {
                            $sheet->getStyle("L{$rowNum}")->getFill()
                                ->setFillType(Fill::FILL_SOLID)
                                ->getStartColor()->setRGB($statusBg);
                        }
                    }
                }

                // Append Totals Row at the bottom
                $totalsRow = ($dataCount > 0 ? $endDataRow : $startDataRow) + 1;

                $sheet->mergeCells("A{$totalsRow}:G{$totalsRow}");
                $sheet->setCellValue("A{$totalsRow}", 'الإجمالي (' . ($stats['total_count'] ?? 0) . ' طلب)');
                $sheet->setCellValue("H{$totalsRow}", round((float) ($stats['total_amount'] ?? 0), 2));
                $sheet->mergeCells("I{$totalsRow}:{$lastCol}{$totalsRow}");
                $sheet->setCellValue(
                    "I{$totalsRow}",
                    'المحول بنجاح: ' . number_format($stats['completed_amount'] ?? 0, 2) . ' SAR (' . ($stats['completed_count'] ?? 0) . ' طلب)'
                    . '  |  بانتظار المصادقة: ' . number_format($stats['pending_approval_amount'] ?? 0, 2) . ' SAR'
                    . '  |  قيد المعالجة: ' . number_format($stats['processing_amount'] ?? 0, 2) . ' SAR'
                );

                $sheet->getStyle("H{$totalsRow}")->getNumberFormat()->setFormatCode('#,##0.00');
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
