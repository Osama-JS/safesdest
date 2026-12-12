<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TaskDriverDocumentLog extends Model
{
    protected $table = 'task_driver_document_logs';

    protected $fillable = [
        'task_id',
        'driver_id',
        'recipient_id',
        'recipient_name',
        'document_type',
        'channel',
        'sent_targets',
        'status',
        'error_message',
        'sent_by',
    ];

    protected $casts = [
        'sent_targets' => 'array',
    ];

    public function task()
    {
        return $this->belongsTo(Task::class, 'task_id');
    }

    public function driver()
    {
        return $this->belongsTo(Driver::class, 'driver_id');
    }

    public function recipient()
    {
        return $this->belongsTo(ClearancePermitRecipient::class, 'recipient_id');
    }

    public function sender()
    {
        return $this->belongsTo(User::class, 'sent_by');
    }
}
