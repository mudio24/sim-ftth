<?php

namespace App\Livewire\Areas;

use App\Livewire\Concerns\HasNetworkDeleteModal;
use App\Models\Area;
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

    #[Url(except: 'all')]
    public string $status = 'all';

    public ?int $confirmingDeleteId = null;

    public string $confirmingDeleteName = '';

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function toggleStatus(int $areaId, NetworkInfrastructureService $service): void
    {
        $area = Area::query()->findOrFail($areaId);
        Gate::authorize('update', $area);

        $updated = $service->toggleAreaStatus($area, Auth::user());
        $this->errorMessage = null;

        $this->dispatch('toast', type: 'success', message: $updated->is_active
            ? "Wilayah {$updated->name} diaktifkan."
            : "Wilayah {$updated->name} dinonaktifkan.");
    }

    protected function resolveDeleteTarget(): ?Model
    {
        return $this->confirmingDeleteId !== null
            ? Area::query()->find($this->confirmingDeleteId)
            : null;
    }

    public function confirmDelete(int $areaId, NetworkDeletionService $deletionService): void
    {
        $area = Area::query()->findOrFail($areaId);
        Gate::authorize('delete', $area);

        $this->confirmingDeleteId = $area->id;
        $this->confirmingDeleteName = $area->name;
        $this->errorMessage = null;
        $this->prepareDeletePlan($area, $deletionService);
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

        $area = Area::query()->findOrFail($this->confirmingDeleteId);
        Gate::authorize('delete', $area);

        try {
            $name = $area->name;
            $service->deleteArea($area, Auth::user(), $this->deleteOptions);
            $this->reset(['confirmingDeleteId', 'confirmingDeleteName', 'errorMessage']);
            $this->resetDeletePlan();
            $this->dispatch('toast', type: 'success', message: "Wilayah {$name} berhasil dihapus.");
        } catch (DomainException $exception) {
            $this->deleteModalError = $exception->getMessage();
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function render()
    {
        Gate::authorize('viewAny', Area::class);

        $areas = Area::query()
            ->with(['villages:id,area_id,name,district'])
            ->withCount(['villages', 'pops', 'olts', 'odps', 'customers'])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('name', 'like', $term)
                        ->orWhere('code', 'like', $term)
                        ->orWhereHas('villages', fn ($vq) => $vq->where('name', 'like', $term)->orWhere('district', 'like', $term));
                });
            })
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.areas.index', [
            'areas' => $areas,
            'canManage' => Gate::allows('create', Area::class),
        ])->layout('components.layouts.app', [
            'title' => 'Data Wilayah',
            'pageTitle' => 'Manajemen wilayah',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Wilayah'],
            ],
        ]);
    }
}
