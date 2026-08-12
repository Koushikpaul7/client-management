<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mail_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('recipient_email');
            $table->string('email_subject');
            $table->string('mail_type'); // 'expiry_30d', 'expiry_15d', 'expiry_3d', 'overdue_bill', 'custom_manual'
            $table->string('status'); // 'sent', 'failed'
            $table->text('error_message')->nullable();
            $table->dateTime('dispatched_at');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mail_logs');
    }
};
