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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('ticket_number')->unique();
            $table->foreignId('client_site_id')->constrained('client_sites')->restrictOnDelete();
            $table->foreignId('sla_policy_id')->constrained('sla_policies')->restrictOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->enum('category', ['new_installation', 'troubleshoot', 'preventive_maintenance', 'dismantle']);
            $table->string('subject');
            $table->text('description');
            $table->enum('status', [
                'open', 'assigned', 'on_the_way', 'in_progress',
                'pending_material', 'resolved', 'closed', 'cancelled'
            ])->default('open');
            $table->timestamp('response_due_at')->nullable();
            $table->timestamp('resolution_due_at')->nullable();
            $table->timestamp('responded_at')->nullable();
            $table->timestamp('resolved_at')->nullable();
            $table->boolean('is_sla_breached')->default(false);
            $table->text('resolution_notes')->nullable();
            $table->string('client_signature_name')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
