<?php

namespace App\Livewire\Odps;

use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\Olt;
use App\Models\Pon;
use App\Services\AppSettingsService;
use App\Services\OdpCapacityService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;

class Map extends Component
{
    #[Url(except: 'all')]
    public string $layerFilter = 'all';

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $areaId = '';

    #[Url(except: '')]
    public string $oltId = '';

    #[Url(except: '')]
    public string $ponId = '';

    #[Url(except: 'all')]
    public string $capacityFilter = 'all';

    #[Url(except: 'all')]
    public string $customerStatusFilter = 'all';

    #[Url(except: false)]
    public bool $onlyWithSplitter = false;

    #[Url(except: false)]
    public bool $onlyCriticalRx = false;

    public function mount(AppSettingsService $settings): void
    {
        if (! request()->query->has('layerFilter')) {
            $this->layerFilter = $settings->mapDefaults()['layer'];
        }
    }

    public function updatedAreaId(): void
    {
        $this->oltId = '';
        $this->ponId = '';
    }

    public function updatedOltId(): void
    {
        $this->ponId = '';
    }

    public function resetFilters(): void
    {
        $this->layerFilter = 'all';
        $this->search = '';
        $this->areaId = '';
        $this->oltId = '';
        $this->ponId = '';
        $this->capacityFilter = 'all';
        $this->customerStatusFilter = 'all';
        $this->onlyWithSplitter = false;
        $this->onlyCriticalRx = false;
    }

    public function render(OdpCapacityService $capacityService, AppSettingsService $settings)
    {
        Gate::authorize('map.view');

        $mapDefaults = $settings->mapDefaults();
        $rxCriticalThreshold = $settings->rxCriticalThreshold();
        $nearFullThreshold = $settings->nearFullThreshold();

        $showOdps = in_array($this->layerFilter, ['all', 'odps'], true)
            && Gate::allows('viewAny', Odp::class);
        $showCustomers = in_array($this->layerFilter, ['all', 'customers'], true)
            && Gate::allows('viewAny', Customer::class);

        $searchTerm = trim($this->search);

        // 1. ODP Markers
        $markers = [];
        $odpsWithoutCoordinates = collect();

        if ($showOdps) {
            $allOdps = Odp::query()
                ->with(['pon:id,olt_id,pon_number', 'pon.olt:id,area_id,name', 'pon.olt.area:id,name'])
                ->when($searchTerm !== '', function ($query) use ($searchTerm): void {
                    $like = '%'.$searchTerm.'%';
                    $query->where(function ($sub) use ($like): void {
                        $sub->where('name', 'like', $like)
                            ->orWhere('code', 'like', $like)
                            ->orWhere('address', 'like', $like);
                    });
                })
                ->when($this->areaId !== '', function ($query): void {
                    $areaId = (int) $this->areaId;
                    $query->whereHas('pon.olt', fn ($oltQuery) => $oltQuery->where('area_id', $areaId));
                })
                ->when($this->oltId !== '', function ($query): void {
                    $oltId = (int) $this->oltId;
                    $query->whereHas('pon', fn ($ponQuery) => $ponQuery->where('olt_id', $oltId));
                })
                ->when($this->ponId !== '', fn ($query) => $query->where('pon_id', (int) $this->ponId))
                ->when($this->onlyWithSplitter, fn ($query) => $query->where('has_additional_splitter', true))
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
                        'type' => 'odp',
                        'code' => $odp->code,
                        'name' => $odp->name,
                        'area_name' => $odp->pon?->olt?->area?->name,
                        'address' => $odp->address,
                        'lat' => (float) $odp->latitude,
                        'lng' => (float) $odp->longitude,
                        'classification' => $cap['classification'],
                        'label' => $cap['label'],
                        'available_ports' => $cap['available_ports'],
                        'total_ports' => $cap['total_ports'],
                        'has_splitter' => (bool) $odp->has_additional_splitter,
                        'splitter_ratio' => $odp->additional_splitter_ratio,
                        'detail_url' => route('odps.show', $odp),
                    ];
                })
                ->values()
                ->all();

            $odpsWithoutCoordinates = $filteredOdps
                ->filter(fn (Odp $odp): bool => $odp->latitude === null || $odp->longitude === null)
                ->values();
        }

        // 2. Customer Markers (only actual GPS coordinates from database)
        $customerMarkers = [];
        $customersWithoutCoordinatesCount = 0;

        if ($showCustomers) {
            $customerBaseQuery = Customer::query()
                ->when($searchTerm !== '', fn ($query) => $query->search($searchTerm))
                ->when($this->areaId !== '', function ($query): void {
                    $areaId = (int) $this->areaId;
                    $query->where(function ($sub) use ($areaId): void {
                        $sub->where('customers.area_id', $areaId)
                            ->orWhereHas('odpPort.odp.pon.olt', fn ($oltQuery) => $oltQuery->where('area_id', $areaId));
                    });
                })
                ->when($this->oltId !== '', function ($query): void {
                    $oltId = (int) $this->oltId;
                    $query->whereHas('odpPort.odp.pon', fn ($ponQuery) => $ponQuery->where('olt_id', $oltId));
                })
                ->when($this->ponId !== '', function ($query): void {
                    $ponId = (int) $this->ponId;
                    $query->whereHas('odpPort.odp', fn ($odpQuery) => $odpQuery->where('pon_id', $ponId));
                })
                ->when($this->customerStatusFilter !== 'all', fn ($query) => $query->where('customers.status', $this->customerStatusFilter))
                ->when($this->onlyCriticalRx, fn ($query) => $query->whereNotNull('customers.rx_power_dbm')->where('customers.rx_power_dbm', '<', $rxCriticalThreshold));

            $customersWithoutCoordinatesCount = (clone $customerBaseQuery)
                ->where(function ($query): void {
                    $query->whereNull('customers.latitude')
                        ->orWhereNull('customers.longitude');
                })
                ->count();

            $customersWithCoords = (clone $customerBaseQuery)
                ->with([
                    'area:id,name,code',
                    'odpPort:id,odp_id,port_number',
                    'odpPort.odp:id,pon_id,code,name,latitude,longitude',
                ])
                ->whereNotNull('customers.latitude')
                ->whereNotNull('customers.longitude')
                ->orderBy('customers.name')
                ->get();

            $customerMarkers = $customersWithCoords
                ->map(static function (Customer $customer): array {
                    $odp = $customer->odpPort?->odp;

                    return [
                        'id' => $customer->id,
                        'type' => 'customer',
                        'name' => $customer->name,
                        'status' => $customer->status->value,
                        'status_label' => $customer->status->label(),
                        'area_name' => $customer->area?->name,
                        'address' => $customer->address,
                        'odp_code' => $odp?->code,
                        'odp_name' => $odp?->name,
                        'odp_lat' => $odp?->latitude !== null ? (float) $odp->latitude : null,
                        'odp_lng' => $odp?->longitude !== null ? (float) $odp->longitude : null,
                        'port_number' => $customer->odpPort?->port_number,
                        'rx_power_dbm' => $customer->rx_power_dbm !== null ? (string) $customer->rx_power_dbm : null,
                        'lat' => (float) $customer->latitude,
                        'lng' => (float) $customer->longitude,
                        'detail_url' => route('customers.show', $customer),
                    ];
                })
                ->values()
                ->all();
        }

        $areas = Area::query()->orderBy('name')->get(['id', 'name', 'code']);
        $olts = Olt::query()
            ->when($this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->get(['id', 'area_id', 'name', 'code'])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $pons = Pon::query()
            ->with('olt:id,name')
            ->when($this->oltId !== '', fn ($query) => $query->where('olt_id', (int) $this->oltId))
            ->when($this->oltId === '' && $this->areaId !== '', function ($query): void {
                $areaId = (int) $this->areaId;
                $query->whereHas('olt', fn ($oltQuery) => $oltQuery->where('area_id', $areaId));
            })
            ->orderBy('olt_id')
            ->orderBy('pon_number')
            ->get(['id', 'olt_id', 'pon_number'])
            ->sortBy(fn (Pon $p): string => ($p->olt?->name ?? '').'|'.str_pad((string) $p->pon_number, 6, '0', STR_PAD_LEFT), SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $pageTitle = match ($this->layerFilter) {
            'odps' => 'Peta Khusus ODP',
            'customers' => 'Peta Khusus Pelanggan',
            default => 'Peta jaringan ODP & Pelanggan',
        };

        return view('livewire.odps.map', [
            'markers' => $markers,
            'customerMarkers' => $customerMarkers,
            'odpsWithoutCoordinates' => $odpsWithoutCoordinates,
            'customersWithoutCoordinatesCount' => $customersWithoutCoordinatesCount,
            'showOdps' => $showOdps,
            'showCustomers' => $showCustomers,
            'areas' => $areas,
            'olts' => $olts,
            'pons' => $pons,
            'mapDefaults' => $mapDefaults,
            'rxCriticalThreshold' => $rxCriticalThreshold,
            'nearFullThreshold' => $nearFullThreshold,
        ])->layout('components.layouts.app', [
            'title' => $pageTitle,
            'pageTitle' => $pageTitle,
            'tabKey' => 'odps.map:'.$this->layerFilter,
            'tabType' => 'map',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Peta Jaringan'],
            ],
        ]);
    }
}
