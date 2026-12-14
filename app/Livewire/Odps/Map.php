<?php

namespace App\Livewire\Odps;

use App\Models\Area;
use App\Models\Odp;
use App\Models\Olt;
use App\Models\Pon;
use App\Services\OdpCapacityService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

class Map extends Component
{
    #[Url(except: '')]
    public string $areaId = '';

    #[Url(except: '')]
    public string $oltId = '';

    #[Url(except: '')]
    public string $ponId = '';

    #[Url(except: 'all')]
    public string $capacityFilter = 'all';

    public function updatedAreaId(): void
    {
        $this->oltId = '';
        $this->ponId = '';
    }

    public function updatedOltId(): void
    {
        $this->ponId = '';
    }

    public function render(OdpCapacityService $capacityService)
    {
        Gate::authorize('viewAny', Odp::class);

        $allOdps = Odp::query()
            ->with(['pon:id,olt_id,pon_number', 'pon.olt:id,area_id,name', 'pon.olt.area:id,name'])
            ->when($this->areaId !== '', function ($query): void {
                $areaId = (int) $this->areaId;
                $query->whereHas('pon.olt', fn ($oltQuery) => $oltQuery->where('area_id', $areaId));
            })
            ->when($this->oltId !== '', function ($query): void {
                $oltId = (int) $this->oltId;
                $query->whereHas('pon', fn ($ponQuery) => $ponQuery->where('olt_id', $oltId));
            })
            ->when($this->ponId !== '', fn ($query) => $query->where('pon_id', (int) $this->ponId))
            ->orderBy('name')
            ->get();

        $capacities = $capacityService->calculateForOdps($allOdps);

        $filteredOdps = $allOdps->filter(function (Odp $odp) use ($capacities): bool {
            if ($this->capacityFilter === 'all') {
                return true;
            }

            return ($capacities[$odp->id]['classification'] ?? null) === $this->capacityFilter;
        })->values();

        $markers = $filteredOdps
            ->filter(fn (Odp $odp): bool => $odp->latitude !== null && $odp->longitude !== null)
            ->map(function (Odp $odp) use ($capacities): array {
                $cap = $capacities[$odp->id];

                return [
                    'id' => $odp->id,
                    'code' => $odp->code,
                    'name' => $odp->name,
                    'lat' => (float) $odp->latitude,
                    'lng' => (float) $odp->longitude,
                    'classification' => $cap['classification'],
                    'label' => $cap['label'],
                    'available_ports' => $cap['available_ports'],
                    'total_ports' => $cap['total_ports'],
                    'detail_url' => route('odps.show', $odp),
                ];
            })
            ->values()
            ->all();

        $odpsWithoutCoordinates = $filteredOdps
            ->filter(fn (Odp $odp): bool => $odp->latitude === null || $odp->longitude === null)
            ->values();

        $areas = Area::query()->orderBy('name')->get(['id', 'name', 'code']);
        $olts = Olt::query()
            ->when($this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->orderBy('name')
            ->get(['id', 'area_id', 'name', 'code']);
        $pons = Pon::query()
            ->with('olt:id,name')
            ->when($this->oltId !== '', fn ($query) => $query->where('olt_id', (int) $this->oltId))
            ->when($this->oltId === '' && $this->areaId !== '', function ($query): void {
                $areaId = (int) $this->areaId;
                $query->whereHas('olt', fn ($oltQuery) => $oltQuery->where('area_id', $areaId));
            })
            ->orderBy('pon_number')
            ->get(['id', 'olt_id', 'pon_number']);

        return view('livewire.odps.map', [
            'markers' => $markers,
            'odpsWithoutCoordinates' => $odpsWithoutCoordinates,
            'areas' => $areas,
            'olts' => $olts,
            'pons' => $pons,
        ])->layout('components.layouts.app', [
            'title' => 'Peta ODP',
            'pageTitle' => 'Peta jaringan ODP',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'ODP', 'url' => route('odps.index')],
                ['label' => 'Peta ODP'],
            ],
        ]);
    }
}
