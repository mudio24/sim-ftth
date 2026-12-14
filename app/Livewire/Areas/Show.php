<?php

namespace App\Livewire\Areas;

use App\Models\Area;
use App\Services\NetworkInfrastructureService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Show extends Component
{
    use WithPagination;

    #[Locked]
    public int $areaId;

    public bool $confirmingDelete = false;

    public ?string $errorMessage = null;

    public function mount(Area $area): void
    {
        Gate::authorize('view', $area);
        $this->areaId = $area->id;
    }

    public function toggleStatus(NetworkInfrastructureService $service): void
    {
        $area = Area::query()->findOrFail($this->areaId);
        Gate::authorize('update', $area);

        $updated = $service->toggleAreaStatus($area, Auth::user());
        $this->errorMessage = null;

        $this->dispatch('toast', type: 'success', message: $updated->is_active
            ? "Wilayah {$updated->name} diaktifkan."
            : "Wilayah {$updated->name} dinonaktifkan.");
    }

    public function confirmDelete(): void
    {
        $area = Area::query()->findOrFail($this->areaId);
        Gate::authorize('delete', $area);
        $this->confirmingDelete = true;
        $this->errorMessage = null;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
    }

    public function deleteConfirmed(NetworkInfrastructureService $service)
    {
        $area = Area::query()->findOrFail($this->areaId);
        Gate::authorize('delete', $area);

        try {
            $name = $area->name;
            $service->deleteArea($area, Auth::user());
            session()->flash('status', "Wilayah {$name} berhasil dihapus.");

            return redirect()->route('areas.index');
        } catch (DomainException $exception) {
            $this->confirmingDelete = false;
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());

            return null;
        }
    }

    public function render()
    {
        $area = Area::query()
            ->withCount(['olts', 'odps', 'customers'])
            ->findOrFail($this->areaId);

        Gate::authorize('view', $area);

        $olts = $area->olts()
            ->withCount('pons')
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.areas.show', [
            'area' => $area,
            'olts' => $olts,
            'canManage' => Gate::allows('update', $area),
        ])->layout('components.layouts.app', [
            'title' => 'Detail Wilayah',
            'pageTitle' => $area->name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Wilayah', 'url' => route('areas.index')],
                ['label' => $area->name],
            ],
        ]);
    }
}
