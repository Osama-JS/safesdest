<?php

namespace App\Http\Controllers\admin;

use App\Http\Controllers\Controller;
use App\Models\ClearancePermitRecipient;
use App\Models\Driver;
use App\Models\Form_Template;
use App\Models\Settings;
use App\Models\Task;
use App\Services\DriverDocumentService;
use Illuminate\Http\Request;

class TaskDriverDocumentController extends Controller
{
    public function __construct(protected DriverDocumentService $service)
    {
        $this->middleware('permission:send_task_clearance_permit')
            ->except(['signedDownload', 'signedDriverOnlyDownload', 'openTasksForExport', 'exportDriversExcel']);
        $this->middleware('permission:view_tasks')
            ->only(['openTasksForExport', 'exportDriversExcel']);
        $this->middleware('permission:export_drivers_excel')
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
     * رابط مؤمّن (Signed URL) لعرض/تحميل ملف الفسح أو التصريح للسائق مباشرة بدون مهمة.
     */
    public function signedDriverOnlyDownload(Request $request, $driverId, $type)
    {
        abort_unless(in_array($type, ['clearance', 'permit'], true), 404);

        $driver = Driver::findOrFail($driverId);
        $pdf = $this->service->buildPdf(null, $driver, $type);
        $filename = $type . '_driver_' . $driverId . '.pdf';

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

        return $this->service->buildDriversExcelResponse($tasks, $docType, $ttlDays, $mapping);
    }
}
