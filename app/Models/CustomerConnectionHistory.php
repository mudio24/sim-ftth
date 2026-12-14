<?php

namespace App\Models;

use App\Enums\ConnectionHistoryAction;
use App\Enums\CustomerStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CustomerConnectionHistory extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'customer_id',
        'performed_by_user_id',
        'old_odp_port_id',
        'new_odp_port_id',
        'action',
        'old_status',
        'new_status',
        'reason',
        'notes',
        'started_at',
        'ended_at',
        'created_at',
    ];

    protected function casts(): array
    {
        return [
            'action' => ConnectionHistoryAction::class,
            'old_status' => CustomerStatus::class,
            'new_status' => CustomerStatus::class,
            'started_at' => 'datetime',
            'ended_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function performedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'performed_by_user_id');
    }

    public function oldOdpPort(): BelongsTo
    {
        return $this->belongsTo(OdpPort::class, 'old_odp_port_id');
    }

    public function newOdpPort(): BelongsTo
    {
        return $this->belongsTo(OdpPort::class, 'new_odp_port_id');
    }
}
