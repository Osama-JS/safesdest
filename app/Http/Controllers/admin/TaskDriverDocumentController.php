<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\ClearancePermitRecipient;
use App\Models\Driver;
use App\Models\Form_Template;
use App\Models\Settings;
use App\Models\Task;
use App\Services\DriverDocumentService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\URL;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class TaskDriverDocumentController extends Controller
{
    public function __construct(protected DriverDocumentService $service)
    {
        $this->middleware('permission:send_task_clearance_permit')
            ->except(['signedDownload', 'openTasksForExport', 'exportDriversExcel']);
        $this->middleware('permission:view_tasks')
            ->only(['openTasksForExport', 'exportDriversExcel']);
    }

    /**
     * الأشخاص المتاحون لاستلام نوع الملف المطلوب + ملخص بيانات السائق.
     */
    public function recipients(Request $request, $taskId)
    {
        $request->validate(['type' => 'required|in:clearance,permit']);

        $task = Task::with('driver')->findOrFail($taskId);
        $user = auth()->user();
        if (!$user || !$user->checkTask($task->id)) {
            return response()->json(['status' => 0, 'message' => __('You do not have permission to do actions to this record')], 403);
        }
        if (!$task->driver) {
            return response()->json(['status' => 0, 'message' => 'هذه المهمة غير مرتبطة بسائق.'], 422);
        }

        $type = $request->type;
        $recipients = ClearancePermitRecipient::where('is_active', true)
            ->orderBy('name')->get()
            ->filter(fn($r) => in_array($type, (array) $r->document_types))
            ->map(fn($r) => [
                'id'                => $r->id,
                'name'              => $r->name,
                'title'             => $r->title,
                'emails'            => array_values((array) $r->emails),
                'whatsapp_numbers'  => array_values((array) $r->whatsapp_numbers),
            ])->values();

        $images   = $this->service->collectDriverImages($task->driver);
        $pdfFiles = $this->service->collectDriverPdfFiles($task->driver);

        $history = \App\Models\TaskDriverDocumentLog::with('sender:id,name')
            ->where('task_id', $task->id)
            ->where('document_type', $type)
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(fn($l) => [
                'id'        => $l->id,
                'recipient' => $l->recipient_name,
                'emails'    => $l->sent_targets['emails'] ?? [],
                'status'    => $l->status,
                'sender'    => $l->sender?->name ?? '-',
                'date'      => $l->created_at?->format('Y-m-d H:i'),
            ]);

        return response()->json([
            'status'       => 1,
            'type_label'   => DriverDocumentService::typeLabel($type),
            'driver'       => ['id' => $task->driver->id, 'name' => $task->driver->name],
            'images_count' => count($images),
            'pdfs_count'   => count($pdfFiles),
            'recipients'   => $recipients,
            'history'      => $history,
        ]);
    }

    /**
     * إنشاء الـ PDF وإرساله للأشخاص المختارين.
     * selections: [{recipient_id, channels: ['email'], emails: ['...']}]
     */
    public function send(Request $request, $taskId)
    {
        $request->validate([
            'type'                    => 'required|in:clearance,permit',
            'selections'              => 'required|array|min:1|max:10',
            'selections.*.recipient_id' => 'required|integer|exists:clearance_permit_recipients,id',
            'selections.*.channels'   => 'required|array|min:1',
            'selections.*.channels.*' => 'in:email,whatsapp',
            'selections.*.emails'     => 'nullable|array',
            'selections.*.emails.*'   => 'email',
        ], [
            'selections.required' => 'يرجى اختيار شخص واحد على الأقل.',
        ]);

        $task = Task::with('driver')->findOrFail($taskId);
        $user = auth()->user();
        if (!$user || !$user->checkTask($task->id)) {
            return response()->json(['status' => 0, 'message' => __('You do not have permission to do actions to this record')], 403);
        }
        $driver = $task->driver;
        if (!$driver) {
            return response()->json(['status' => 0, 'message' => 'هذه المهمة غير مرتبطة بسائق.'], 422);
        }

        $type = $request->type;
        $pdfRaw = null;
        $results = [];
        $ok = 0;
        $fail = 0;

        try {
            $bundle = $this->service->buildPdfBundle($task, $driver, $type);
        } catch (\Throwable $e) {
            return response()->json(['status' => 0, 'message' => 'تعذر إنشاء ملف PDF: ' . $e->getMessage()], 500);
        }

        foreach ($request->selections as $sel) {
            $recipient = ClearancePermitRecipient::where('is_active', true)->find($sel['recipient_id']);
            if (!$recipient || !in_array($type, (array) $recipient->document_types)) {
                $fail++;
                $results[] = ['recipient_id' => $sel['recipient_id'], 'success' => false, 'message' => 'الشخص غير متاح لهذا النوع من الملفات.'];
                continue;
            }

            $channels = array_unique($sel['channels']);
            $selectedEmails = !empty($sel['emails']) ? array_values($sel['emails']) : null;
            $res = $this->service->sendToRecipient($task, $driver, $recipient, $type, $channels, $bundle, $selectedEmails);
            $res['recipient_id'] = $recipient->id;
            $res['whatsapp_pending'] = in_array('whatsapp', $channels, true);
            $results[] = $res;
            $res['success'] ? $ok++ : $fail++;
        }

        $label = DriverDocumentService::typeLabel($type);
        return response()->json([
            'status'  => $ok > 0 ? 1 : 0,
            'message' => "{$label}: تم الإرسال إلى {$ok} شخص" . ($fail ? "، وفشل {$fail}" : '') . '.',
            'results' => $results,
        ], $ok > 0 ? 200 : 422);
    }

    /**
     * معاينة الملف مباشرة (بدون إرسال).
     */
    public function preview(Request $request, $taskId)
    {
        $request->validate(['type' => 'required|in:clearance,permit']);
        $task = Task::with('driver')->findOrFail($taskId);
        $user = auth()->user();
        abort_unless($user && $user->checkTask($task->id), 403);
        abort_unless($task->driver, 422, 'المهمة غير مرتبطة بسائق.');

        $pdf = $this->service->buildPdf($task, $task->driver, $request->type);
        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $request->type . '_task_' . $task->id . '.pdf"');
    }

    /**
     * رابط مؤمّن (Signed URL) لعرض/تحميل ملف الفسح أو التصريح من ملف الإكسل.
     */
    public function signedDownload(Request $request, $taskId, $driverId, $type)
    {
        abort_unless(in_array($type, ['clearance', 'permit'], true), 404);

        $task = Task::with('driver')->findOrFail($taskId);
        abort_unless($task->driver && (int) $task->driver_id === (int) $driverId, 404);

        $pdf = $this->service->buildPdf($task, $task->driver, $type);
        $filename = $type . '_driver_' . $driverId . '_task_' . $taskId . '.pdf';

        return response($pdf)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', 'inline; filename="' . $filename . '"');
    }

    /**
     * جلب المهام غير المغلقة + قوالب السائقين وحقولها لتهيئة نافذة التصدير إلى Excel.
     */
    public function openTasksForExport(Request $request)
    {
        $tasks = Task::with(['driver:id,name,phone,phone_code,form_template_id', 'customer:id,name', 'pickup:id,address', 'delivery:id,address', 'vehicle_size.type.vehicle'])
            ->where('closed', false)
            ->orderByDesc('id')
            ->get()
            ->map(function ($t) {
                $vehicleName = trim(($t->vehicle_size?->type?->vehicle?->name ?? '') . ' ' . ($t->vehicle_size?->type?->name ?? '') . ' ' . ($t->vehicle_size?->name ?? ''));
                return [
                    'id'               => $t->id,
                    'status'           => $t->status,
                    'customer_name'    => $t->customer?->name ?? '—',
                    'driver_id'        => $t->driver_id,
                    'driver_name'      => $t->driver?->name ?? null,
                    'driver_phone'     => $t->driver ? trim(($t->driver->phone_code ? $t->driver->phone_code . ' ' : '') . ($t->driver->phone ?? '')) : null,
                    'pickup_address'   => $t->pickup?->address ?? '—',
                    'delivery_address' => $t->delivery?->address ?? '—',
                    'vehicle_name'     => $vehicleName ?: '—',
                    'has_driver'       => (bool) $t->driver_id,
                ];
            })
            ->values();

        $templates = Form_Template::with(['fields' => fn($q) => $q->orderBy('id')])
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

        $defaultTemplateId = (int) Settings::getValue('driver_template', 2);
        $savedRaw = Settings::getValue('driver_excel_export_mapping');
        $savedMapping = $savedRaw ? json_decode($savedRaw, true) : null;

        return response()->json([
            'status'              => 1,
            'tasks'               => $tasks,
            'templates'           => $templates,
            'default_template_id' => $defaultTemplateId,
            'saved_mapping'       => is_array($savedMapping) ? $savedMapping : null,
        ]);
    }

    /**
     * تصدير بيانات السائقين للمهام المحددة إلى ملف Excel مطابق لـ DRIVER DETAIL UPDATED.xlsx مع رابط الفسح/التصريح المؤمّن.
     */
    public function exportDriversExcel(Request $request)
    {
        $request->validate([
            'task_ids'        => 'required|array|min:1',
            'task_ids.*'      => 'integer',
            'doc_type'        => 'required|in:clearance,permit',
            'link_ttl_days'   => 'nullable|integer|in:0,7,30,90',
            'template_id'     => 'nullable|integer',
            'mapping'         => 'nullable|array',
        ]);

        $docType = $request->input('doc_type', 'clearance');
        $ttlDays = (int) $request->input('link_ttl_days', 30);
        $mapping = $request->input('mapping', []);

        $tasks = Task::with(['driver', 'customer'])
            ->whereIn('id', $request->input('task_ids', []))
            ->where('closed', false)
            ->whereNotNull('driver_id')
            ->orderByDesc('id')
            ->get();

        if ($tasks->isEmpty()) {
            return response()->json([
                'status'  => 0,
                'message' => 'لا توجد مهام غير مغلقة مرتبطة بسائق ضمن التحديد.',
            ], 422);
        }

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

        foreach ($tasks as $task) {
            $driver = $task->driver;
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

            $routeParams = [
                'task'   => $task->id,
                'driver' => $driver->id,
                'type'   => $docType,
            ];
            $signedUrl = ($ttlDays > 0)
                ? URL::temporarySignedRoute('signed.driver_document.pdf', now()->addDays($ttlDays), $routeParams)
                : URL::signedRoute('signed.driver_document.pdf', $routeParams);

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

        // If user only selected vehicle_number (legacy single mapping), auto-append plate letters if present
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
