<?php

namespace App\Mail;

use App\Models\ClearancePermitRecipient;
use App\Models\Driver;
use App\Models\Task;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class DriverDocumentMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public Task $task,
        public Driver $driver,
        public ClearancePermitRecipient $recipient,
        public string $type,
        public string $typeLabel,
        public string $pdfRaw,
        public string $filename,
        public array $extraAttachments = []
    ) {
    }

    public function build()
    {
        $mail = $this->subject("{$this->typeLabel} - السائق {$this->driver->name} - مهمة #{$this->task->id}")
            ->view('emails.driver-document')
            ->attachData($this->pdfRaw, $this->filename, ['mime' => 'application/pdf']);

        foreach ($this->extraAttachments as $att) {
            if (!empty($att['path']) && is_file($att['path'])) {
                $name = preg_replace('/[^\p{L}\p{N}\s_\-\.]/u', '_', (string) ($att['label'] ?? 'document')) . '.pdf';
                $mail->attach($att['path'], [
                    'as'   => $name,
                    'mime' => 'application/pdf',
                ]);
            }
        }

        return $mail;
    }
}
