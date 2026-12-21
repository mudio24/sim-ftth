<?php

namespace App\Models;

use App\Enums\OdpStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Odc extends Model
{
    use HasFactory;

    protected $fillable = [
        'area_id',
        'pon_id',
        'area_village_id',
        'code',
        'name',
        'splitter_ratio',
        'port_capacity',
        'in_power_dbm',
        'out_power_dbm',
        'address',
        'latitude',
        'longitude',
        'status',
        'description',
    ];

    protected function casts(): array
    {
        return [
            'port_capacity' => 'integer',
            'in_power_dbm' => 'decimal:2',
            'out_power_dbm' => 'decimal:2',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'status' => OdpStatus::class,
        ];
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class);
    }

    public function pon(): BelongsTo
    {
        return $this->belongsTo(Pon::class);
    }

    public function village(): BelongsTo
    {
        return $this->belongsTo(AreaVillage::class, 'area_village_id');
    }

    public function odps(): HasMany
    {
        return $this->hasMany(Odp::class);
    }
}
