<?php

namespace App\Livewire\Odps;

use App\Enums\OdpStatus;
use App\Models\Area;
use App\Models\Odp;
use App\Models\Olt;
use App\Models\Pon;
use App\Services\OdpCapacityService;
use App\Services\OdpService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $areaId = '';

    #[Url(except: '')]
    public string $oltId = '';

    #[Url(except: '')]
    public string $ponId = '';

    #[Url(except: 'all')]
    public string $status = 'all';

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
        $this->resetPage();
    }

    public function updatedOltId(): void
    {
        $this->ponId = '';
        $this->resetPage();
    }

    public function updatedPonId(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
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

    public function confirmDelete(int $odpId): void
    {
        $odp = Odp::query()->findOrFail($odpId);
        Gate::authorize('delete', $odp);

        $this->confirmingDeleteId = $odp->id;
        $this->confirmingDeleteName = $odp->name;
        $this->errorMessage = null;
    }

    public function cancelDelete(): void
    {
        $this->reset(['confirmingDeleteId', 'confirmingDeleteName']);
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
            $service->deleteOdp($odp, Auth::user());
            $this->reset(['confirmingDeleteId', 'confirmingDeleteName', 'errorMessage']);
            $this->dispatch('toast', type: 'success', message: "ODP {$name} berhasil dihapus.");
        } catch (DomainException $exception) {
            $this->reset(['confirmingDeleteId', 'confirmingDeleteName']);
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function render(OdpCapacityService $capacityService)
    {
        Gate::authorize('viewAny', Odp::class);

        $odps = Odp::query()
            ->with(['pon:id,olt_id,pon_number,label', 'pon.olt:id,area_id,name,code', 'pon.olt.area:id,name,code'])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhere('address', 'like', $term)
                        ->orWhere('location_hint', 'like', $term);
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
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->orderBy('name')
            ->paginate(15);

        $capacities = $capacityService->calculateForOdps($odps->getCollection());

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
            ->get(['id', 'olt_id', 'pon_number', 'label']);

        return view('livewire.odps.index', [
            'odps' => $odps,
            'capacities' => $capacities,
            'areas' => $areas,
            'olts' => $olts,
            'pons' => $pons,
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
