<?php

namespace App\Models;

use App\Enums\OdpPortStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class OdpPort extends Model
{
    use HasFactory;

    protected $fillable = [
        'odp_id',
        'port_number',
        'status',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'port_number' => 'integer',
            'status' => OdpPortStatus::class,
        ];
    }

    public function odp(): BelongsTo
    {
        return $this->belongsTo(Odp::class);
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function isUsableForCustomer(): bool
    {
        return $this->status === OdpPortStatus::Available;
    }
}
