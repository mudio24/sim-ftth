<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OpticalPowerHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'pon_id',
        'odp_id',
        'odp_port_id',
        'customer_id',
        'recorded_by_user_id',
        'sfp_type',
        'olt_tx_dbm',
        'odp_in_dbm',
        'odp_out_dbm',
        'customer_rx_dbm',
        'total_loss_db',
        'onu_type',
        'source',
        'notes',
        'measured_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'olt_tx_dbm' => 'decimal:2',
            'odp_in_dbm' => 'decimal:2',
            'odp_out_dbm' => 'decimal:2',
            'customer_rx_dbm' => 'decimal:2',
            'total_loss_db' => 'decimal:2',
            'measured_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function pon(): BelongsTo
    {
        return $this->belongsTo(Pon::class);
    }

    public function odp(): BelongsTo
    {
        return $this->belongsTo(Odp::class);
    }

    public function odpPort(): BelongsTo
    {
        return $this->belongsTo(OdpPort::class);
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function recordedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'recorded_by_user_id');
    }
}
