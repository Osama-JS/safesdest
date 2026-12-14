<?php

namespace App\Services;

use App\Mail\DriverDocumentMail;
use App\Models\ActivityLog;
use App\Models\ClearancePermitRecipient;
use App\Models\Driver;
use App\Models\Task;
use App\Models\TaskDriverDocumentLog;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\URL;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

/**
 * توليد ملف الفسح / التصريح للسائق (PDF) وإرساله بالبريد وتسجيل العملية.
 */
class DriverDocumentService
{
    public const TYPES = [
        'clearance' => 'ملف الفسح',
        'permit'    => 'ملف التصريح',
    ];

    public function __construct(protected PdfService $pdfService)
    {
    }

    public static function typeLabel(string $type): string
    {
        return self::TYPES[$type] ?? $type;
    }

    /**
     * استخراج صور السائق من بياناته الإضافية (كل صورة تُعرض في صفحة مستقلة).
     */
    public function collectDriverImages(Driver $driver): array
    {
        $images = [];
        $data = is_array($driver->additional_data) ? $driver->additional_data : [];

        foreach ($data as $key => $item) {
            if (!is_array($item)) {
                continue;
            }
            $value = $item['value'] ?? null;
            if (empty($value) || !is_string($value)) {
                continue;
            }
            if (!preg_match('/\.(jpg|jpeg|png|gif|webp)$/i', $value)) {
                continue;
            }
            $path = $this->resolveStoragePath($value);
            if ($path) {
                $images[] = [
                    'label'      => $item['label'] ?? (string) $key,
                    'path'       => $path,
                    'text'       => !empty($item['text']) ? (string) $item['text'] : null,
                    'expiration' => !empty($item['expiration']) ? (string) $item['expiration'] : null,
                ];
            }
        }

        return $images;
    }

    /**
     * استخراج ملفات PDF الخاصة بالسائق من بياناته الإضافية.
     */
    public function collectDriverPdfFiles(Driver $driver): array
    {
        $pdfs = [];
        $data = is_array($driver->additional_data) ? $driver->additional_data : [];

        foreach ($data as $key => $item) {
            if (!is_array($item)) {
                continue;
            }
            $value = $item['value'] ?? null;
            if (empty($value) || !is_string($value) || !preg_match('/\.pdf$/i', $value)) {
                continue;
            }
            $path = $this->resolveStoragePath($value);
            if ($path) {
                $pdfs[] = [
                    'label'      => $item['label'] ?? (string) $key,
                    'path'       => $path,
                    'text'       => !empty($item['text']) ? (string) $item['text'] : null,
                    'expiration' => !empty($item['expiration']) ? (string) $item['expiration'] : null,
                ];
            }
        }

        return $pdfs;
    }

    protected function resolveStoragePath(string $value): ?string
    {
        $clean = preg_replace('/^storage\//', '', ltrim($value, '/'));
        $candidates = [
            public_path($value),
            public_path('storage/' . $clean),
            storage_path('app/public/' . $clean),
            storage_path('app/' . $clean),
        ];
        foreach ($candidates as $path) {
            if (is_file($path)) {
                return $path;
            }
        }
        return null;
    }

    /**
     * توليد حزمة الـ PDF مع دمج ملفات PDF الخاصة بالسائق.
     *
     * @return array{pdf: string, unmerged: array}
     */
    public function buildPdfBundle(?Task $task, Driver $driver, string $type): array
    {
        if ($task) {
            $task->loadMissing(['customer', 'pickup', 'delivery', 'vehicle_size.type.vehicle']);
        }
        $driver->loadMissing(['team', 'vehicle_size.type.vehicle']);

        $images   = $this->collectDriverImages($driver);
        $pdfFiles = $this->collectDriverPdfFiles($driver);

        return $this->pdfService->generateStandardRawWithPdfs('admin.tasks.driver_document_pdf', [
            'task'      => $task,
            'driver'    => $driver,
            'type'      => $type,
            'typeLabel' => self::typeLabel($type),
            'images'    => $images,
            'pdfFiles'  => $pdfFiles,
            'issuedBy'  => Auth::user()?->name,
            'issuedAt'  => now(),
        ], $pdfFiles);
    }

    /**
     * توليد محتوى الـ PDF الخام (للمعاينة المباشرة).
     */
    public function buildPdf(?Task $task, Driver $driver, string $type): string
    {
        return $this->buildPdfBundle($task, $driver, $type)['pdf'];
    }

    /**
     * الإرسال الفعلي لمستلم واحد + التسجيل.
     *
     * @param  array $channels ['email'] (الواتساب مؤجل)
     * @param  array|null $selectedEmails إيميلات محددة من قائمة المستلم
     * @param  array|null $bundle حزمة ['pdf' => string, 'unmerged' => array]
     */
    public function sendToRecipient(Task $task, Driver $driver, ClearancePermitRecipient $recipient, string $type, array $channels, $bundle = null, ?array $selectedEmails = null): array
    {
        $typeLabel = self::typeLabel($type);
        $channels  = array_values(array_intersect($channels, ['email']));
        $availableEmails = array_values(array_filter((array) $recipient->emails));
        $emails = !empty($selectedEmails)
            ? array_values(array_intersect($availableEmails, $selectedEmails))
            : $availableEmails;

        if (empty($channels)) {
            return ['success' => false, 'message' => 'يرجى اختيار وسيلة إرسال صالحة (البريد الإلكتروني).'];
        }
        if (empty($emails)) {
            return ['success' => false, 'message' => 'لا توجد عناوين بريد إلكتروني محددة أو مسجلة لهذا الشخص.'];
        }

        $status = 'sent';
        $error  = null;

        try {
            MailConfigService::apply();
            if (is_string($bundle)) {
                $bundle = ['pdf' => $bundle, 'unmerged' => []];
            } elseif (!is_array($bundle) || empty($bundle['pdf'])) {
                $bundle = $this->buildPdfBundle($task, $driver, $type);
            }

            $filename = ($type === 'clearance' ? 'clearance' : 'permit') . "_task_{$task->id}_driver_{$driver->id}.pdf";

            Mail::to($emails)->send(new DriverDocumentMail(
                $task,
                $driver,
                $recipient,
                $type,
                $typeLabel,
                $bundle['pdf'],
                $filename,
                $bundle['unmerged'] ?? []
            ));
        } catch (\Throwable $e) {
            $status = 'failed';
            $error  = $e->getMessage();
            Log::error('DriverDocumentService send failed: ' . $e->getMessage(), [
                'task_id' => $task->id, 'driver_id' => $driver->id, 'recipient_id' => $recipient->id, 'type' => $type,
            ]);
        }

        $this->record($task, $driver, $recipient, $type, 'email', ['emails' => $emails], $status, $error);

        return $status === 'sent'
            ? ['success' => true, 'message' => "تم إرسال {$typeLabel} إلى {$recipient->name} (" . implode(', ', $emails) . ") بنجاح."]
            : ['success' => false, 'message' => "فشل إرسال {$typeLabel} إلى {$recipient->name}: {$error}"];
    }

    /**
     * تسجيل العملية في جدول سجل المستندات + سجل النشاطات العام (Logs).
     */
    protected function record(Task $task, Driver $driver, ClearancePermitRecipient $recipient, string $type, string $channel, array $targets, string $status, ?string $error): void
    {
        $typeLabel = self::typeLabel($type);

        $log = TaskDriverDocumentLog::create([
            'task_id'        => $task->id,
            'driver_id'      => $driver->id,
            'recipient_id'   => $recipient->id,
            'recipient_name' => $recipient->name,
            'document_type'  => $type,
            'channel'        => $channel,
            'sent_targets'   => $targets,
            'status'         => $status,
            'error_message'  => $error,
            'sent_by'        => Auth::id(),
        ]);

        try {
            if (Auth::check() && Auth::user() instanceof \App\Models\User) {
                ActivityLog::create([
                    'user_id'    => Auth::id(),
                    'action'     => $status === 'sent' ? "إرسال {$typeLabel}" : "فشل إرسال {$typeLabel}",
                    'table_name' => 'task_driver_document_logs',
                    'record_id'  => (string) $log->id,
                    'old_values' => null,
                    'new_values' => [
                        'task_id'     => $task->id,
                        'driver'      => $driver->name . ' (#' . $driver->id . ')',
                        'recipient'   => $recipient->name,
                        'document'    => $typeLabel,
                        'channel'     => $channel,
                        'targets'     => $targets,
                        'status'      => $status,
                        'error'       => $error,
                    ],
                    'ip_address' => request()->ip(),
                ]);
            }

            $task->history()->create([
                'action_type' => 'driver_document_' . $type,
                'description' => ($status === 'sent'
                    ? "تم إرسال {$typeLabel} للسائق {$driver->name} إلى {$recipient->name} عبر البريد الإلكتروني."
                    : "فشل إرسال {$typeLabel} للسائق {$driver->name} إلى {$recipient->name}."),
                'ip'          => request()->ip(),
                'user_id'     => Auth::id(),
            ]);
        } catch (\Throwable $e) {
            Log::warning('DriverDocumentService log failed: ' . $e->getMessage());
        }
    }

    /**
     * بناء ملف Excel لبيانات السائقين (سواء من المهام أو من صفحة السائقين مباشرة) مع عمود الرابط المؤمّن.
     */
    public function buildDriversExcelResponse(iterable $items, string $docType, int $ttlDays, array $mapping)
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Driver Details');

        $linkHeader = $docType === 'permit' ? 'Permit Link' : 'Clearance Link';
        $headers = [
            'A' => 'SR #',
            'B' => "Driver's Name",
            'C' => 'Iqama Number',
            'D' => 'Mobile Number',
            'E' => 'Truck No',
            'F' => 'License Expiry',
            'G' => "Owner I'D",
            'H' => 'Sequnce No',
            'I' => 'Nationality',
            'J' => $linkHeader,
        ];

        foreach ($headers as $col => $title) {
            $sheet->setCellValue("{$col}1", $title);
        }

        $sheet->getStyle('A1:J1')->applyFromArray([
            'font' => [
                'bold'  => true,
                'color' => ['rgb' => 'FFFFFF'],
                'size'  => 11,
            ],
            'fill' => [
                'fillType'   => Fill::FILL_SOLID,
                'startColor' => ['rgb' => '1E293B'],
            ],
            'alignment' => [
                'horizontal' => Alignment::HORIZONTAL_CENTER,
                'vertical'   => Alignment::VERTICAL_CENTER,
            ],
            'borders' => [
                'allBorders' => [
                    'borderStyle' => Border::BORDER_THIN,
                    'color'       => ['rgb' => 'CBD5E1'],
                ],
            ],
        ]);
        $sheet->getRowDimension(1)->setRowHeight(26);

        $rowNum = 2;
        $sr = 1;

        foreach ($items as $item) {
            $task = $item instanceof Task ? $item : null;
            $driver = $item instanceof Task ? $item->driver : ($item instanceof Driver ? $item : null);
            if (!$driver) {
                continue;
            }

            $iqamaNumber   = $this->extractMappedDriverValue($driver, $mapping['iqama_number'] ?? null);
            $mobileNumber  = $this->formatDriverMobile($driver);
            $truckNo       = $this->extractTruckNo($driver, $mapping['truck_no'] ?? null);
            $licenseExpiry = $this->extractLicenseExpiry($driver, $mapping['license_expiry'] ?? null);
            $ownerId       = $this->extractMappedDriverValue($driver, $mapping['owner_id'] ?? null);
            $sequenceNo    = $this->extractMappedDriverValue($driver, $mapping['sequence_no'] ?? null);
            $nationality   = $this->extractMappedDriverValue($driver, $mapping['nationality'] ?? null);

            if ($task) {
                $routeName = 'signed.driver_document.pdf';
                $routeParams = ['task' => $task->id, 'driver' => $driver->id, 'type' => $docType];
            } else {
                $routeName = 'signed.driver_only_document.pdf';
                $routeParams = ['driver' => $driver->id, 'type' => $docType];
            }

            $signedUrl = ($ttlDays > 0)
                ? URL::temporarySignedRoute($routeName, now()->addDays($ttlDays), $routeParams)
                : URL::signedRoute($routeName, $routeParams);

            $sheet->setCellValue("A{$rowNum}", $sr);
            $sheet->setCellValue("B{$rowNum}", (string) $driver->name);
            $sheet->setCellValueExplicit("C{$rowNum}", (string) $iqamaNumber, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("D{$rowNum}", (string) $mobileNumber, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("E{$rowNum}", (string) $truckNo, DataType::TYPE_STRING);
            $sheet->setCellValue("F{$rowNum}", (string) $licenseExpiry);
            $sheet->setCellValueExplicit("G{$rowNum}", (string) $ownerId, DataType::TYPE_STRING);
            $sheet->setCellValueExplicit("H{$rowNum}", (string) $sequenceNo, DataType::TYPE_STRING);
            $sheet->setCellValue("I{$rowNum}", (string) $nationality);

            $sheet->setCellValue("J{$rowNum}", $signedUrl);
            $sheet->getCell("J{$rowNum}")->getHyperlink()->setUrl($signedUrl);
            $sheet->getStyle("J{$rowNum}")->applyFromArray([
                'font' => [
                    'color'     => ['rgb' => '0284C7'],
                    'underline' => 'single',
                ],
            ]);

            $bgColor = ($sr % 2 === 0) ? 'F8FAFC' : 'FFFFFF';
            $sheet->getStyle("A{$rowNum}:J{$rowNum}")->applyFromArray([
                'fill' => [
                    'fillType'   => Fill::FILL_SOLID,
                    'startColor' => ['rgb' => $bgColor],
                ],
                'alignment' => [
                    'vertical'   => Alignment::VERTICAL_CENTER,
                    'horizontal' => Alignment::HORIZONTAL_CENTER,
                ],
                'borders' => [
                    'allBorders' => [
                        'borderStyle' => Border::BORDER_THIN,
                        'color'       => ['rgb' => 'E2E8F0'],
                    ],
                ],
            ]);
            $sheet->getStyle("B{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getStyle("J{$rowNum}")->getAlignment()->setHorizontal(Alignment::HORIZONTAL_LEFT);
            $sheet->getRowDimension($rowNum)->setRowHeight(22);

            $sr++;
            $rowNum++;
        }

        foreach (range('A', 'I') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        $sheet->getColumnDimension('J')->setWidth(55);
        $sheet->freezePane('A2');

        $filename = 'DRIVER_DETAIL_' . strtoupper($docType) . '_' . now()->format('Y-m-d_H-i') . '.xlsx';

        return response()->streamDownload(function () use ($spreadsheet) {
            $writer = new Xlsx($spreadsheet);
            $writer->save('php://output');
        }, $filename, [
            'Content-Type'        => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control'       => 'max-age=0',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
        ]);
    }

    protected function normalizeFieldNames(string|array|null $fieldNames): array
    {
        if (is_string($fieldNames)) {
            $fieldNames = trim($fieldNames) !== '' ? [trim($fieldNames)] : [];
        }
        if (!is_array($fieldNames)) {
            return [];
        }
        return array_values(array_filter(array_map(fn($v) => is_string($v) ? trim($v) : '', $fieldNames)));
    }

    protected function extractMappedDriverValue(Driver $driver, string|array|null $fieldNames): string
    {
        $names = $this->normalizeFieldNames($fieldNames);
        if (empty($names)) {
            return '';
        }
        $data = is_array($driver->additional_data) ? $driver->additional_data : [];
        $parts = [];

        foreach ($names as $fieldName) {
            $item = $data[$fieldName] ?? null;
            $valStr = '';
            if (!is_array($item)) {
                $valStr = is_scalar($item) ? trim((string) $item) : '';
            } elseif (!empty($item['text'])) {
                $valStr = trim((string) $item['text']);
            } else {
                $val = $item['value'] ?? '';
                if (is_scalar($val)) {
                    $valStr = trim((string) $val);
                    if (preg_match('/\.(jpg|jpeg|png|gif|webp|pdf)$/i', $valStr)) {
                        $valStr = !empty($item['expiration']) ? trim((string) $item['expiration']) : '';
                    }
                }
            }
            if ($valStr !== '') {
                $parts[] = $valStr;
            }
        }

        return implode(' ', $parts);
    }

    protected function extractTruckNo(Driver $driver, string|array|null $fieldNames): string
    {
        $names = $this->normalizeFieldNames($fieldNames);
        $base = $this->extractMappedDriverValue($driver, $names);

        if (count($names) === 1 && $names[0] === 'vehicle_number') {
            $data = is_array($driver->additional_data) ? $driver->additional_data : [];
            $letters = [];
            foreach (['right_letter', 'middle_letter', 'left_letter'] as $lk) {
                $lv = trim((string) ($data[$lk]['value'] ?? ''));
                if ($lv !== '') {
                    $letters[] = $lv;
                }
            }
            if (!empty($letters)) {
                $plateSuffix = implode(' ', $letters);
                if ($base !== '' && !str_contains($base, $plateSuffix)) {
                    return trim($base . ' ' . $plateSuffix);
                }
            }
        }
        return $base;
    }

    protected function extractLicenseExpiry(Driver $driver, string|array|null $fieldNames): string
    {
        $names = $this->normalizeFieldNames($fieldNames);
        if (empty($names)) {
            return '';
        }
        $data = is_array($driver->additional_data) ? $driver->additional_data : [];
        $parts = [];

        foreach ($names as $fieldName) {
            $item = $data[$fieldName] ?? null;
            $raw = '';
            if (is_array($item)) {
                $raw = trim((string) ($item['expiration'] ?? ''));
                if ($raw === '' && !empty($item['value']) && !preg_match('/\.(jpg|jpeg|png|gif|webp|pdf)$/i', (string) $item['value'])) {
                    $raw = trim((string) $item['value']);
                }
            } elseif (is_scalar($item)) {
                $raw = trim((string) $item);
            }
            if ($raw === '') {
                continue;
            }
            try {
                $parts[] = Carbon::parse($raw)->format('F j, Y');
            } catch (\Throwable $e) {
                $parts[] = $raw;
            }
        }

        return implode(' ', $parts);
    }

    protected function formatDriverMobile(Driver $driver): string
    {
        $phone = trim((string) ($driver->phone ?? ''));
        if ($phone === '') {
            return '';
        }
        $code = trim((string) ($driver->phone_code ?? ''));
        if ($code !== '' && !str_starts_with($phone, '+') && !str_starts_with($phone, '0')) {
            return $code . ' ' . $phone;
        }
        return $phone;
    }
}
