<?php

namespace App\Models;

use App\Enums\OdpStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Odp extends Model
{
    use HasFactory;

    protected $fillable = [
        'area_id',
        'area_village_id',
        'pon_id',
        'odc_id',
        'name',
        'code',
        'address',
        'location_hint',
        'latitude',
        'longitude',
        'status',
        'in_power_dbm',
        'out_power_dbm',
        'has_additional_splitter',
        'additional_splitter_ratio',
        'additional_splitter_notes',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'status' => OdpStatus::class,
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'in_power_dbm' => 'decimal:2',
            'out_power_dbm' => 'decimal:2',
            'has_additional_splitter' => 'boolean',
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(AreaVillage::class, 'area_village_id');
    }

    public function pon(): BelongsTo
    {
        return $this->belongsTo(Pon::class);
    }

    public function odc(): BelongsTo
    {
        return $this->belongsTo(Odc::class);
    }

    public function ports(): HasMany
    {
        return $this->hasMany(OdpPort::class);
    }

    public function customers(): HasManyThrough
    {
        return $this->hasManyThrough(Customer::class, OdpPort::class);
    }

    public function capacityHistories(): HasMany
    {
        return $this->hasMany(OdpCapacityHistory::class);
    }

    public function notes(): HasMany
    {
        return $this->hasMany(OdpNote::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(OdpPhoto::class);
    }

    public function opticalPowerHistories(): HasMany
    {
        return $this->hasMany(OpticalPowerHistory::class)->latest('measured_at')->latest('id');
    }
}
