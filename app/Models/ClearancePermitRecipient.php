<?php

namespace App\Models;

use App\Traits\LogsActivity;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClearancePermitRecipient extends Model
{
    use LogsActivity, SoftDeletes;

    protected $table = 'clearance_permit_recipients';

    protected $fillable = [
        'name',
        'title',
        'emails',
        'whatsapp_numbers',
        'document_types',
        'notes',
        'is_active',
        'created_by',
    ];

    protected $casts = [
        'emails'           => 'array',
        'whatsapp_numbers' => 'array',
        'document_types'   => 'array',
        'is_active'        => 'boolean',
    ];

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function logs()
    {
        return $this->hasMany(TaskDriverDocumentLog::class, 'recipient_id');
    }
}
