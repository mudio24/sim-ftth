<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\OpticalPowerHistory;
use App\Models\Pon;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class OpticalPowerService
{
    /**
     * Catat pengukuran redaman end-to-end (Out SFP OLT -> In/Out ODP -> RX Pelanggan)
     * serta perbarui nilai terbaru pada PON, ODP, dan Pelanggan bila tersedia.
     *
     * @param  array{
     *     pon_id?: ?int,
     *     odp_id?: ?int,
     *     odp_port_id?: ?int,
     *     customer_id?: ?int,
     *     sfp_type?: ?string,
     *     olt_tx_dbm?: float|string|null,
     *     odp_in_dbm?: float|string|null,
     *     odp_out_dbm?: float|string|null,
     *     customer_rx_dbm?: float|string|null,
     *     onu_type?: ?string,
     *     source?: string,
     *     notes?: ?string
     * }  $data
     */
    public function recordMeasurement(array $data, ?User $actor = null, bool $logActivity = true): OpticalPowerHistory
    {
        return DB::transaction(function () use ($data, $actor, $logActivity): OpticalPowerHistory {
            $customer = isset($data['customer_id'])
                ? Customer::query()->with('odpPort.odp.pon')->find($data['customer_id'])
                : null;

            $port = isset($data['odp_port_id'])
                ? OdpPort::query()->with('odp.pon')->find($data['odp_port_id'])
                : $customer?->odpPort;

            $odp = isset($data['odp_id'])
                ? Odp::query()->with('pon')->find($data['odp_id'])
                : $port?->odp;

            $pon = isset($data['pon_id'])
                ? Pon::query()->find($data['pon_id'])
                : $odp?->pon;

            $sfpType = $data['sfp_type'] ?? $pon?->sfp_type;
            $oltTx = $this->normalizeDbm($data['olt_tx_dbm'] ?? $pon?->sfp_tx_power_dbm);
            $odpIn = $this->normalizeDbm($data['odp_in_dbm'] ?? $odp?->in_power_dbm);
            $odpOut = $this->normalizeDbm($data['odp_out_dbm'] ?? $odp?->out_power_dbm);
            $custRx = $this->normalizeDbm($data['customer_rx_dbm'] ?? $customer?->rx_power_dbm);
            $onuType = $data['onu_type'] ?? $customer?->onu_type;

            $totalLoss = ($oltTx !== null && $custRx !== null)
                ? number_format((float) $oltTx - (float) $custRx, 2, '.', '')
                : null;

            if ($pon && ($sfpType !== null || $oltTx !== null)) {
                $pon->fill(array_filter([
                    'sfp_type' => $sfpType,
                    'sfp_tx_power_dbm' => $oltTx,
                ], static fn ($v): bool => $v !== null))->save();
            }

            if ($odp && ($odpIn !== null || $odpOut !== null)) {
                $odp->fill(array_filter([
                    'in_power_dbm' => $odpIn,
                    'out_power_dbm' => $odpOut,
                ], static fn ($v): bool => $v !== null))->save();
            }

            if ($customer && ($custRx !== null || $onuType !== null)) {
                $customer->fill(array_filter([
                    'onu_type' => $onuType,
                    'rx_power_dbm' => $custRx,
                ], static fn ($v): bool => $v !== null))->save();
            }

            $history = OpticalPowerHistory::query()->create([
                'pon_id' => $pon?->id,
                'odp_id' => $odp?->id,
                'odp_port_id' => $port?->id,
                'customer_id' => $customer?->id,
                'recorded_by_user_id' => $actor?->id,
                'sfp_type' => $sfpType,
                'olt_tx_dbm' => $oltTx,
                'odp_in_dbm' => $odpIn,
                'odp_out_dbm' => $odpOut,
                'customer_rx_dbm' => $custRx,
                'total_loss_db' => $totalLoss,
                'onu_type' => $onuType,
                'source' => $data['source'] ?? 'manual',
                'notes' => $data['notes'] ?? null,
                'measured_at' => now(),
            ]);

            if ($logActivity && $actor) {
                ActivityLog::query()->create([
                    'user_id' => $actor->id,
                    'action' => 'optical.recorded',
                    'subject_type' => OpticalPowerHistory::class,
                    'subject_id' => $history->id,
                    'description' => 'Mencatat riwayat redaman optik jaringan.',
                    'properties' => [
                        'pon_id' => $pon?->id,
                        'odp_id' => $odp?->id,
                        'customer_id' => $customer?->id,
                        'olt_tx_dbm' => $oltTx,
                        'odp_in_dbm' => $odpIn,
                        'odp_out_dbm' => $odpOut,
                        'customer_rx_dbm' => $custRx,
                    ],
                ]);
            }

            return $history;
        });
    }

    private function normalizeDbm(mixed $value): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }
}
