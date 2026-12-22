<?php

namespace App\Livewire\Odps;

use App\Enums\OdpStatus;
use App\Livewire\Concerns\HasNetworkDeleteModal;
use App\Models\Area;
use App\Models\Odc;
use App\Models\Odp;
use App\Models\Olt;
use App\Models\Pon;
use App\Services\NetworkDeletionService;
use App\Services\OdpCapacityService;
use App\Services\OdpService;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use HasNetworkDeleteModal, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $areaId = '';

    #[Url(except: '')]
    public string $oltId = '';

    #[Url(except: '')]
    public string $ponId = '';

    #[Url(except: '')]
    public string $odcId = '';

    #[Url(except: 'all')]
    public string $status = 'all';

    #[Url(except: 'all')]
    public string $capacity = 'all';

    public ?int $confirmingDeleteId = null;

    public string $confirmingDeleteName = '';

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAreaId(): void
    {
        $this->oltId = '';
        $this->ponId = '';
        $this->odcId = '';
        $this->resetPage();
    }

    public function updatedOltId(): void
    {
        $this->ponId = '';
        $this->odcId = '';
        $this->resetPage();
    }

    public function updatedPonId(): void
    {
        $this->odcId = '';
        $this->resetPage();
    }

    public function updatedOdcId(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedCapacity(): void
    {
        $this->resetPage();
    }

    public function setCapacity(string $capacity): void
    {
        $allowed = ['all', 'available', 'near_full', 'full', 'maintenance', 'inactive', 'unconfigured'];
        $this->capacity = in_array($capacity, $allowed, true) ? $capacity : 'all';
        $this->resetPage();
    }

    public function toggleActive(int $odpId, OdpService $service): void
    {
        $odp = Odp::query()->findOrFail($odpId);
        Gate::authorize('update', $odp);

        $nextStatus = $odp->status === OdpStatus::Active
            ? OdpStatus::Inactive
            : OdpStatus::Active;

        $updated = $service->updateOdpStatus($odp, $nextStatus, Auth::user());
        $this->errorMessage = null;

        $this->dispatch('toast', type: 'success', message: $updated->status === OdpStatus::Active
            ? "ODP {$updated->name} diaktifkan."
            : "ODP {$updated->name} dinonaktifkan.");
    }

    protected function resolveDeleteTarget(): ?Model
    {
        return $this->confirmingDeleteId !== null
            ? Odp::query()->find($this->confirmingDeleteId)
            : null;
    }

    public function confirmDelete(int $odpId, NetworkDeletionService $deletionService): void
    {
        $odp = Odp::query()->findOrFail($odpId);
        Gate::authorize('delete', $odp);

        $this->confirmingDeleteId = $odp->id;
        $this->confirmingDeleteName = $odp->name;
        $this->errorMessage = null;
        $this->prepareDeletePlan($odp, $deletionService);
    }

    public function cancelDelete(): void
    {
        $this->reset(['confirmingDeleteId', 'confirmingDeleteName']);
        $this->resetDeletePlan();
    }

    public function deleteConfirmed(OdpService $service): void
    {
        if ($this->confirmingDeleteId === null) {
            return;
        }

        $odp = Odp::query()->findOrFail($this->confirmingDeleteId);
        Gate::authorize('delete', $odp);

        try {
            $name = $odp->name;
            $service->deleteOdp($odp, Auth::user(), $this->deleteOptions);
            $this->reset(['confirmingDeleteId', 'confirmingDeleteName', 'errorMessage']);
            $this->resetDeletePlan();
            $this->dispatch('toast', type: 'success', message: "ODP {$name} berhasil dihapus.");
        } catch (DomainException $exception) {
            $this->deleteModalError = $exception->getMessage();
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function render(OdpCapacityService $capacityService)
    {
        Gate::authorize('viewAny', Odp::class);

        $capacitySummary = $capacityService->getDashboardSummary();
        $validCapacities = ['available', 'near_full', 'full', 'maintenance', 'inactive', 'unconfigured'];
        $capacityIds = in_array($this->capacity, $validCapacities, true)
            ? $capacityService->getOdpIdsByClassification($this->capacity)
            : null;

        $odps = Odp::query()
            ->with([
                'odc:id,name,code',
                'village:id,name,district',
                'pon:id,olt_id,pon_number,label',
                'pon.olt:id,area_id,pop_id,name,code',
                'pon.olt.area:id,name,code',
                'pon.olt.pop:id,name,code',
            ])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhere('address', 'like', $term)
                        ->orWhere('location_hint', 'like', $term)
                        ->orWhereHas('odc', fn ($odcQuery) => $odcQuery->where('name', 'like', $term)->orWhere('code', 'like', $term))
                        ->orWhereHas('village', fn ($vQuery) => $vQuery->where('name', 'like', $term)->orWhere('district', 'like', $term));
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
            ->when($this->odcId !== '', fn ($query) => $query->where('odc_id', (int) $this->odcId))
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->when($capacityIds !== null, function ($query) use ($capacityIds): void {
                if ($capacityIds === []) {
                    $query->whereRaw('1 = 0');

                    return;
                }

                $query->whereIn('id', $capacityIds);
            })
            ->orderBy('name')
            ->paginate(15);

        $capacities = $capacityService->calculateForOdps($odps->getCollection());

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
            ->get(['id', 'olt_id', 'pon_number', 'label'])
            ->sortBy(fn (Pon $p): string => ($p->olt?->name ?? '').'|'.str_pad((string) $p->pon_number, 6, '0', STR_PAD_LEFT), SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        $odcs = Odc::query()
            ->when($this->ponId !== '', fn ($query) => $query->where('pon_id', (int) $this->ponId))
            ->when($this->ponId === '' && $this->oltId !== '', fn ($query) => $query->whereHas('pon', fn ($pq) => $pq->where('olt_id', (int) $this->oltId)))
            ->when($this->ponId === '' && $this->oltId === '' && $this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->get(['id', 'name', 'code'])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('livewire.odps.index', [
            'odps' => $odps,
            'capacities' => $capacities,
            'capacitySummary' => $capacitySummary,
            'areas' => $areas,
            'olts' => $olts,
            'pons' => $pons,
            'odcs' => $odcs,
            'canManage' => Gate::allows('create', Odp::class),
        ])->layout('components.layouts.app', [
            'title' => 'Data ODP',
            'pageTitle' => 'Manajemen ODP',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'ODP'],
            ],
        ]);
    }
}
