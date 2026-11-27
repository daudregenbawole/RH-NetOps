<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Client extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'client_code',
        'company_name',
        'pic_name',
        'pic_phone',
        'pic_email',
        'contract_type',
        'contract_start',
        'contract_end',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'contract_start' => 'date',
            'contract_end' => 'date',
        ];
    }

    public function sites(): HasMany
    {
        return $this->hasMany(ClientSite::class);
    }
}