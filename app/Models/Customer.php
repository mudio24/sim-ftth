<?php

namespace App\Models;

use App\Enums\CustomerStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Customer extends Model
{
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'area_id',
        'area_village_id',
        'odp_port_id',
        'name',
        'phone',
        'email',
        'address',
        'latitude',
        'longitude',
        'service_package',
        'status',
        'installed_at',
        'onu_serial_number',
        'onu_type',
        'rx_power_dbm',
        'mac_address',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'status' => CustomerStatus::class,
            'installed_at' => 'date',
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'rx_power_dbm' => 'decimal:2',
            'deleted_at' => 'datetime',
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

    public function odpPort(): BelongsTo
    {
        return $this->belongsTo(OdpPort::class);
    }

    public function connectionHistories(): HasMany
    {
        return $this->hasMany(CustomerConnectionHistory::class);
    }

    public function opticalPowerHistories(): HasMany
    {
        return $this->hasMany(OpticalPowerHistory::class)->latest('measured_at')->latest('id');
    }

    /**
     * Pencarian pelanggan server-side yang dapat dipakai ulang oleh modul pencarian global.
     * Mencakup nama, telepon, alamat, wilayah, desa, POP, OLT, PON, ODC, ODP, dan nomor port.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $raw = trim((string) $term);
        if ($raw === '') {
            return $query;
        }

        $like = '%'.$raw.'%';

        return $query->where(function (Builder $sub) use ($raw, $like): void {
            $sub->where('customers.name', 'like', $like)
                ->orWhere('customers.phone', 'like', $like)
                ->orWhere('customers.address', 'like', $like)
                ->orWhereHas('village', function (Builder $village) use ($like): void {
                    $village->where('name', 'like', $like)->orWhere('district', 'like', $like);
                })
                ->orWhereHas('odpPort.odp', function (Builder $odp) use ($like): void {
                    $odp->where('code', 'like', $like)->orWhere('name', 'like', $like);
                })
                ->orWhereHas('odpPort.odp.odc', function (Builder $odc) use ($like): void {
                    $odc->where('code', 'like', $like)->orWhere('name', 'like', $like);
                })
                ->orWhereHas('odpPort.odp.pon.olt', function (Builder $olt) use ($like): void {
                    $olt->where('name', 'like', $like)->orWhere('code', 'like', $like);
                })
                ->orWhereHas('odpPort.odp.pon.olt.pop', function (Builder $pop) use ($like): void {
                    $pop->where('name', 'like', $like)->orWhere('code', 'like', $like);
                });

            if (ctype_digit($raw)) {
                $number = (int) $raw;
                $sub->orWhereHas('odpPort', fn (Builder $port) => $port->where('port_number', $number))
                    ->orWhereHas('odpPort.odp.pon', fn (Builder $pon) => $pon->where('pon_number', $number));
            } else {
                $sub->orWhereHas('area', function (Builder $area) use ($like): void {
                    $area->where('name', 'like', $like)->orWhere('code', 'like', $like);
                });
            }
        });
    }
}
