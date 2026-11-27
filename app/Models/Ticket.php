<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Ticket extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'ticket_number',
        'client_site_id',
        'sla_policy_id',
        'created_by',
        'category',
        'subject',
        'description',
        'status',
        'response_due_at',
        'resolution_due_at',
        'responded_at',
        'resolved_at',
        'is_sla_breached',
        'resolution_notes',
        'client_signature_name',
    ];

    protected function casts(): array
    {
        return [
            'response_due_at' => 'datetime',
            'resolution_due_at' => 'datetime',
            'responded_at' => 'datetime',
            'resolved_at' => 'datetime',
            'is_sla_breached' => 'boolean',
        ];
    }

    public function clientSite(): BelongsTo
    {
        return $this->belongsTo(ClientSite::class);
    }

    public function slaPolicy(): BelongsTo
    {
        return $this->belongsTo(SlaPolicy::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(TicketAssignment::class);
    }

    public function assetLogs(): HasMany
    {
        return $this->hasMany(TicketAssetLog::class);
    }

    public function evidences(): HasMany
    {
        return $this->hasMany(TicketEvidence::class);
    }

    public function costs(): HasMany
    {
        return $this->hasMany(TicketCost::class);
    }

    public function getTotalCostAttribute(): float
    {
        return (float) $this->costs()->sum('total_cost');
    }
}