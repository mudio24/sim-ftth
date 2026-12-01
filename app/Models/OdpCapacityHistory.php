<?php

namespace App\Models;

use App\Enums\CapacityStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OdpCapacityHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'odp_id',
        'recorded_by_user_id',
        'total_ports',
        'occupied_ports',
        'available_ports',
        'reserved_ports',
        'damaged_ports',
        'utilization_percentage',
        'capacity_status',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'total_ports' => 'integer',
            'occupied_ports' => 'integer',
            'available_ports' => 'integer',
            'reserved_ports' => 'integer',
            'damaged_ports' => 'integer',
            'utilization_percentage' => 'decimal:2',
            'capacity_status' => CapacityStatus::class,
            'recorded_at' => 'datetime',
        ];
    }

    public function odp(): BelongsTo
    {
        return $this->belongsTo(Odp::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
