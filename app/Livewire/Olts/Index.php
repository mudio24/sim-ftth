<?php

namespace App\Livewire\Olts;

use App\Livewire\Concerns\HasNetworkDeleteModal;
use App\Models\Area;
use App\Models\Olt;
use App\Models\Pop;
use App\Services\NetworkDeletionService;
use App\Services\NetworkInfrastructureService;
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
    public string $popId = '';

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
        $this->popId = '';
        $this->resetPage();
    }

    public function updatedPopId(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function toggleStatus(int $oltId, NetworkInfrastructureService $service): void
    {
        $olt = Olt::query()->findOrFail($oltId);
        Gate::authorize('update', $olt);

        $updated = $service->toggleOltStatus($olt, Auth::user());
        $this->errorMessage = null;

        $this->dispatch('toast', type: 'success', message: $updated->is_active
            ? "OLT {$updated->name} diaktifkan."
            : "OLT {$updated->name} dinonaktifkan.");
    }

    protected function resolveDeleteTarget(): ?Model
    {
        return $this->confirmingDeleteId !== null
            ? Olt::query()->find($this->confirmingDeleteId)
            : null;
    }

    public function confirmDelete(int $oltId, NetworkDeletionService $deletionService): void
    {
        $olt = Olt::query()->findOrFail($oltId);
        Gate::authorize('delete', $olt);

        $this->confirmingDeleteId = $olt->id;
        $this->confirmingDeleteName = $olt->name;
        $this->errorMessage = null;
        $this->prepareDeletePlan($olt, $deletionService);
    }

    public function cancelDelete(): void
    {
        $this->reset(['confirmingDeleteId', 'confirmingDeleteName']);
        $this->resetDeletePlan();
    }

    public function deleteConfirmed(NetworkInfrastructureService $service): void
    {
        if ($this->confirmingDeleteId === null) {
            return;
        }

        $olt = Olt::query()->findOrFail($this->confirmingDeleteId);
        Gate::authorize('delete', $olt);

        try {
            $name = $olt->name;
            $service->deleteOlt($olt, Auth::user(), $this->deleteOptions);
            $this->reset(['confirmingDeleteId', 'confirmingDeleteName', 'errorMessage']);
            $this->resetDeletePlan();
            $this->dispatch('toast', type: 'success', message: "OLT {$name} berhasil dihapus.");
        } catch (DomainException $exception) {
            $this->deleteModalError = $exception->getMessage();
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function render()
    {
        Gate::authorize('viewAny', Olt::class);

        $olts = Olt::query()
            ->with(['area:id,name,code', 'pop:id,name,code'])
            ->withCount('pons')
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhere('address', 'like', $term)
                        ->orWhereHas('area', function ($areaQuery) use ($term): void {
                            $areaQuery->where('name', 'like', $term)
                                ->orWhere('code', 'like', $term);
                        })
                        ->orWhereHas('pop', function ($popQuery) use ($term): void {
                            $popQuery->where('name', 'like', $term)
                                ->orWhere('code', 'like', $term);
                        });
                });
            })
            ->when($this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->when($this->popId !== '', fn ($query) => $query->where('pop_id', (int) $this->popId))
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15);

        $areas = Area::query()->orderBy('name')->get(['id', 'name', 'code']);
        $pops = Pop::query()
            ->when($this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->orderBy('name')
            ->get(['id', 'area_id', 'name', 'code']);

        return view('livewire.olts.index', [
            'olts' => $olts,
            'areas' => $areas,
            'pops' => $pops,
            'canManage' => Gate::allows('create', Olt::class),
        ])->layout('components.layouts.app', [
            'title' => 'Data OLT',
            'pageTitle' => 'Manajemen OLT',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'OLT'],
            ],
        ]);
    }
}
