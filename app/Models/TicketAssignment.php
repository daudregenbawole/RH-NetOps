<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TicketAssignment extends Model
{
    use HasFactory;

    protected $fillable = [
        'ticket_id',
        'technician_id',
        'assigned_by',
        'is_lead',
        'departed_at',
        'checkin_at',
        'checkin_lat',
        'checkin_lng',
        'checkout_at',
    ];

    protected function casts(): array
    {
        return [
            'is_lead' => 'boolean',
            'departed_at' => 'datetime',
            'checkin_at' => 'datetime',
            'checkin_lat' => 'decimal:7',
            'checkin_lng' => 'decimal:7',
            'checkout_at' => 'datetime',
        ];
    }

    public function ticket(): BelongsTo
    {
        return $this->belongsTo(Ticket::class);
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'technician_id');
    }

    public function assigner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }
}