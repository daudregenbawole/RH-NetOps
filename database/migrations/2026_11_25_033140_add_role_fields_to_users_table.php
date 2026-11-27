<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('employee_code')->unique()->nullable()->after('id');
            $table->string('phone', 25)->nullable()->after('email');
            $table->enum('role', ['super_admin', 'noc_dispatcher', 'technician', 'finance', 'manager'])
                  ->default('technician')
                  ->after('password');
            $table->string('zone_area')->nullable()->after('role');
            $table->boolean('is_active')->default(true)->after('zone_area');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['employee_code', 'phone', 'role', 'zone_area', 'is_active']);
        });
    }
};