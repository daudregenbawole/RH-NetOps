<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class NetworkAsset extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'asset_tag',
        'erp_sku_code',
        'device_type',
        'brand',
        'model',
        'serial_number',
        'mac_address',
        'ip_address',
        'client_site_id',
        'status',
        'installed_date',
        'warranty_end',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'installed_date' => 'date',
            'warranty_end' => 'date',
        ];
    }

    public function clientSite(): BelongsTo
    {
        return $this->belongsTo(ClientSite::class);
    }

    public function assetLogs(): HasMany
    {
        return $this->hasMany(TicketAssetLog::class);
    }
}