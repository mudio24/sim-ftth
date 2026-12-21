<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pon extends Model
{
    use HasFactory;

    protected $fillable = [
        'olt_id',
        'pon_number',
        'label',
        'sfp_type',
        'sfp_tx_power_dbm',
        'description',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'pon_number' => 'integer',
            'sfp_tx_power_dbm' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }

    public function olt(): BelongsTo
    {
        return $this->belongsTo(Olt::class);
    }

    public function odcs(): HasMany
    {
        return $this->hasMany(Odc::class);
    }

    public function odps(): HasMany
    {
        return $this->hasMany(Odp::class);
    }

    public function opticalPowerHistories(): HasMany
    {
        return $this->hasMany(OpticalPowerHistory::class)->latest('measured_at')->latest('id');
    }
}
