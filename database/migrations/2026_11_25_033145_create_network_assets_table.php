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
        Schema::create('network_assets', function (Blueprint $table) {
            $table->id();
            $table->string('asset_tag')->unique();
            $table->string('erp_sku_code')->nullable();
            $table->enum('device_type', ['ont', 'router', 'switch', 'access_point', 'olt', 'cctv', 'other']);
            $table->string('brand');
            $table->string('model');
            $table->string('serial_number')->unique();
            $table->string('mac_address')->unique()->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->foreignId('client_site_id')->nullable()->constrained('client_sites')->nullOnDelete();
            $table->enum('status', ['in_stock', 'deployed', 'maintenance', 'faulty', 'retired'])->default('in_stock');
            $table->date('installed_date')->nullable();
            $table->date('warranty_end')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('network_assets');
    }
};
