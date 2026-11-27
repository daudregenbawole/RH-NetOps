<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class ClientSite extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'client_id',
        'site_code',
        'site_name',
        'address',
        'city',
        'latitude',
        'longitude',
        'site_pic_name',
        'site_pic_phone',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function tickets(): HasMany
    {
        return $this->hasMany(Ticket::class);
    }

    public function networkAssets(): HasMany
    {
        return $this->hasMany(NetworkAsset::class);
    }
}