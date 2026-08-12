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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->string('service_name');
            $table->string('service_type'); // 'web_dev', 'shared_hosting', 'vps', 'domain', 'monthly_maintenance', 'extra_feature', 'custom'
            $table->date('purchase_date');
            $table->date('expiry_date')->nullable()->index();
            $table->string('billing_cycle'); // 'one_time', 'monthly', 'yearly'
            $table->decimal('amount', 10, 2);
            $table->string('status')->default('active'); // 'active', 'expiring_soon', 'expired', 'suspended', 'cancelled'
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
