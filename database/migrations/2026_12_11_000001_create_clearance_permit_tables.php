<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clearance_permit_recipients', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('title')->nullable();
            $table->json('emails')->nullable();
            $table->json('whatsapp_numbers')->nullable();
            $table->json('document_types')->nullable(); // ['clearance', 'permit']
            $table->text('notes')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedBigInteger('created_by')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('task_driver_document_logs', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('task_id')->index();
            $table->unsignedBigInteger('driver_id')->index();
            $table->unsignedBigInteger('recipient_id')->nullable()->index();
            $table->string('recipient_name');
            $table->string('document_type', 30)->index(); // clearance | permit
            $table->string('channel', 30)->default('email'); // email | whatsapp | both
            $table->json('sent_targets')->nullable(); // {emails: [], whatsapp_numbers: []}
            $table->string('status', 30)->default('sent'); // sent | failed
            $table->text('error_message')->nullable();
            $table->unsignedBigInteger('sent_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('task_driver_document_logs');
        Schema::dropIfExists('clearance_permit_recipients');
    }
};
