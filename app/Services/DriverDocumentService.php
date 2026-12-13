<?php

namespace App\Services;

use App\Mail\DriverDocumentMail;
use App\Models\ActivityLog;
use App\Models\ClearancePermitRecipient;
use App\Models\Driver;
use App\Models\Task;
use App\Models\TaskDriverDocumentLog;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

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
}
