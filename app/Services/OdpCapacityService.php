<?php

namespace App\Services;

use App\Enums\CapacityStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Models\Odp;
use App\Models\OdpCapacityHistory;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class OdpCapacityService
{
    public function nearFullThreshold(): float
    {
        return (float) config('ftth.capacity.near_full_threshold_percent', 70.0);
    }

    /**
     * Hitung metrik dan klasifikasi kapasitas untuk satu ODP menggunakan query agregasi.
     *
     * @return array{
     *     total_ports: int,
     *     occupied_ports: int,
     *     reserved_ports: int,
     *     damaged_ports: int,
     *     available_ports: int,
     *     utilization_percentage: float,
     *     classification: string,
     *     label: string
     * }
     */
    public function calculateForOdp(Odp $odp): array
    {
        $counts = DB::table('odp_ports')
            ->where('odp_id', $odp->id)
            ->selectRaw(
                'COUNT(*) as total_ports, '.
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as occupied_ports, '.
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as reserved_ports, '.
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as damaged_ports',
                [
                    OdpPortStatus::Occupied->value,
                    OdpPortStatus::Reserved->value,
                    OdpPortStatus::Damaged->value,
                ]
            )
            ->first();

        return $this->buildMetrics(
            $odp->status,
            (int) ($counts?->total_ports ?? 0),
            (int) ($counts?->occupied_ports ?? 0),
            (int) ($counts?->reserved_ports ?? 0),
            (int) ($counts?->damaged_ports ?? 0),
        );
    }

    /**
     * Hitung kapasitas untuk sekumpulan ODP sekaligus dalam satu query agregasi (menghindari N+1).
     *
     * @param  Collection<int, Odp>  $odps
     * @return array<int, array<string, mixed>>
     */
    public function calculateForOdps(Collection $odps): array
    {
        $ids = $odps->pluck('id')->all();
        if ($ids === []) {
            return [];
        }

        $rows = DB::table('odp_ports')
            ->whereIn('odp_id', $ids)
            ->groupBy('odp_id')
            ->selectRaw(
                'odp_id, COUNT(*) as total_ports, '.
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as occupied_ports, '.
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as reserved_ports, '.
                'SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as damaged_ports',
                [
                    OdpPortStatus::Occupied->value,
                    OdpPortStatus::Reserved->value,
                    OdpPortStatus::Damaged->value,
                ]
            )
            ->get()
            ->keyBy('odp_id');

        $result = [];
        foreach ($odps as $odp) {
            $row = $rows->get($odp->id);
            $result[$odp->id] = $this->buildMetrics(
                $odp->status,
                (int) ($row?->total_ports ?? 0),
                (int) ($row?->occupied_ports ?? 0),
                (int) ($row?->reserved_ports ?? 0),
                (int) ($row?->damaged_ports ?? 0),
            );
        }

        return $result;
    }

    /**
     * Ringkasan agregat seluruh ODP untuk Dashboard & monitoring.
     *
     * @return array{available: int, near_full: int, full: int, maintenance: int, inactive: int, unconfigured: int}
     */
    public function getDashboardSummary(): array
    {
        $threshold = $this->nearFullThreshold();
        $perOdpQuery = $this->perOdpStatsSubquery();
        $availableExpr = '(total_ports - occupied_ports - reserved_ports - damaged_ports)';

        $summary = DB::query()
            ->fromSub($perOdpQuery, 'odp_stats')
            ->selectRaw(
                'SUM(CASE WHEN odp_status = ? THEN 1 ELSE 0 END) as maintenance_count, '.
                'SUM(CASE WHEN odp_status = ? THEN 1 ELSE 0 END) as inactive_count, '.
                'SUM(CASE WHEN odp_status = ? AND total_ports = 0 THEN 1 ELSE 0 END) as unconfigured_count, '.
                "SUM(CASE WHEN odp_status = ? AND total_ports > 0 AND {$availableExpr} <= 0 THEN 1 ELSE 0 END) as full_count, ".
                "SUM(CASE WHEN odp_status = ? AND total_ports > 0 AND {$availableExpr} > 0 AND (occupied_ports * 100.0 / total_ports) >= (? + 0.0) THEN 1 ELSE 0 END) as near_full_count, ".
                "SUM(CASE WHEN odp_status = ? AND total_ports > 0 AND {$availableExpr} > 0 AND (occupied_ports * 100.0 / total_ports) < (? + 0.0) THEN 1 ELSE 0 END) as available_count",
                [
                    OdpStatus::Maintenance->value,
                    OdpStatus::Inactive->value,
                    OdpStatus::Active->value,
                    OdpStatus::Active->value,
                    OdpStatus::Active->value,
                    $threshold,
                    OdpStatus::Active->value,
                    $threshold,
                ]
            )
            ->first();

        return [
            'available' => (int) ($summary?->available_count ?? 0),
            'near_full' => (int) ($summary?->near_full_count ?? 0),
            'full' => (int) ($summary?->full_count ?? 0),
            'maintenance' => (int) ($summary?->maintenance_count ?? 0),
            'inactive' => (int) ($summary?->inactive_count ?? 0),
            'unconfigured' => (int) ($summary?->unconfigured_count ?? 0),
        ];
    }

    /**
     * Ambil daftar ID ODP sesuai klasifikasi kapasitas (satu sumber aturan dengan getDashboardSummary).
     *
     * @return list<int>
     */
    public function getOdpIdsByClassification(string $classification): array
    {
        $threshold = $this->nearFullThreshold();
        $availableExpr = '(total_ports - occupied_ports - reserved_ports - damaged_ports)';

        $query = DB::query()->fromSub($this->perOdpStatsSubquery(), 'odp_stats');

        match ($classification) {
            'maintenance' => $query->where('odp_status', OdpStatus::Maintenance->value),
            'inactive' => $query->where('odp_status', OdpStatus::Inactive->value),
            'unconfigured' => $query->where('odp_status', OdpStatus::Active->value)->where('total_ports', 0),
            'full' => $query->where('odp_status', OdpStatus::Active->value)
                ->where('total_ports', '>', 0)
                ->whereRaw("{$availableExpr} <= 0"),
            'near_full' => $query->where('odp_status', OdpStatus::Active->value)
                ->where('total_ports', '>', 0)
                ->whereRaw("{$availableExpr} > 0")
                ->whereRaw('(occupied_ports * 100.0 / total_ports) >= (? + 0.0)', [$threshold]),
            'available' => $query->where('odp_status', OdpStatus::Active->value)
                ->where('total_ports', '>', 0)
                ->whereRaw("{$availableExpr} > 0")
                ->whereRaw('(occupied_ports * 100.0 / total_ports) < (? + 0.0)', [$threshold]),
            default => $query->whereRaw('1 = 0'),
        };

        return $query->pluck('id')->map(static fn ($id): int => (int) $id)->all();
    }

    private function perOdpStatsSubquery()
    {
        return DB::table('odps')
            ->leftJoin('odp_ports', 'odps.id', '=', 'odp_ports.odp_id')
            ->groupBy('odps.id', 'odps.status')
            ->selectRaw(
                'odps.id, odps.status as odp_status, COUNT(odp_ports.id) as total_ports, '.
                'SUM(CASE WHEN odp_ports.status = ? THEN 1 ELSE 0 END) as occupied_ports, '.
                'SUM(CASE WHEN odp_ports.status = ? THEN 1 ELSE 0 END) as reserved_ports, '.
                'SUM(CASE WHEN odp_ports.status = ? THEN 1 ELSE 0 END) as damaged_ports',
                [
                    OdpPortStatus::Occupied->value,
                    OdpPortStatus::Reserved->value,
                    OdpPortStatus::Damaged->value,
                ]
            );
    }

    public function recordSnapshot(Odp $odp, ?User $actor = null): OdpCapacityHistory
    {
        $metrics = $this->calculateForOdp($odp);

        $capacityStatus = match ($metrics['classification']) {
            'full' => CapacityStatus::Full,
            'near_full' => CapacityStatus::NearFull,
            default => CapacityStatus::Available,
        };

        return OdpCapacityHistory::create([
            'odp_id' => $odp->id,
            'recorded_by_user_id' => $actor?->id,
            'total_ports' => $metrics['total_ports'],
            'occupied_ports' => $metrics['occupied_ports'],
            'available_ports' => $metrics['available_ports'],
            'reserved_ports' => $metrics['reserved_ports'],
            'damaged_ports' => $metrics['damaged_ports'],
            'utilization_percentage' => $metrics['utilization_percentage'],
            'capacity_status' => $capacityStatus,
            'recorded_at' => now(),
        ]);
    }

    /**
     * @return array{
     *     total_ports: int,
     *     occupied_ports: int,
     *     reserved_ports: int,
     *     damaged_ports: int,
     *     available_ports: int,
     *     utilization_percentage: float,
     *     classification: string,
     *     label: string
     * }
     */
    public function buildMetrics(
        OdpStatus $odpStatus,
        int $totalPorts,
        int $occupiedPorts,
        int $reservedPorts,
        int $damagedPorts,
    ): array {
        $availablePorts = max(0, $totalPorts - $occupiedPorts - $reservedPorts - $damagedPorts);
        $utilization = $totalPorts > 0 ? round(($occupiedPorts / $totalPorts) * 100, 2) : 0.0;
        $threshold = $this->nearFullThreshold();

        // Urutan prioritas: Maintenance & Inactive tidak boleh tertimpa status kapasitas
        if ($odpStatus === OdpStatus::Maintenance) {
            $classification = 'maintenance';
            $label = 'Maintenance';
        } elseif ($odpStatus === OdpStatus::Inactive) {
            $classification = 'inactive';
            $label = 'Nonaktif';
        } elseif ($totalPorts === 0) {
            $classification = 'unconfigured';
            $label = 'Belum ada port';
        } elseif ($availablePorts === 0) {
            $classification = 'full';
            $label = 'Penuh';
        } elseif ($utilization >= $threshold) {
            $classification = 'near_full';
            $label = 'Hampir penuh';
        } else {
            $classification = 'available';
            $label = 'Tersedia';
        }

        return [
            'total_ports' => $totalPorts,
            'occupied_ports' => $occupiedPorts,
            'reserved_ports' => $reservedPorts,
            'damaged_ports' => $damagedPorts,
            'available_ports' => $availablePorts,
            'utilization_percentage' => $utilization,
            'classification' => $classification,
            'label' => $label,
        ];
    }
}
