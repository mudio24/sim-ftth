<?php

namespace App\Livewire\Pops;

use App\Livewire\Concerns\HasNetworkDeleteModal;
use App\Models\Pop;
use App\Services\NetworkDeletionService;
use App\Services\NetworkInfrastructureService;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Show extends Component
{
    use HasNetworkDeleteModal, WithPagination;

    #[Locked]
    public int $popId;

    public bool $confirmingDelete = false;

    public ?string $errorMessage = null;

    public function mount(Pop $pop): void
    {
        Gate::authorize('view', $pop);
        $this->popId = $pop->id;
    }

    public function toggleStatus(NetworkInfrastructureService $service): void
    {
        $pop = Pop::query()->findOrFail($this->popId);
        Gate::authorize('update', $pop);

        $updated = $service->togglePopStatus($pop, Auth::user());
        $this->errorMessage = null;
        $this->dispatch('toast', type: 'success', message: $updated->is_active
            ? "POP {$updated->name} diaktifkan."
            : "POP {$updated->name} dinonaktifkan.");
    }

    protected function resolveDeleteTarget(): ?Model
    {
        return $this->confirmingDelete ? Pop::query()->find($this->popId) : null;
    }

    public function confirmDelete(NetworkDeletionService $deletionService): void
    {
        $pop = Pop::query()->findOrFail($this->popId);
        Gate::authorize('delete', $pop);
        $this->confirmingDelete = true;
        $this->errorMessage = null;
        $this->prepareDeletePlan($pop, $deletionService);
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
        $this->resetDeletePlan();
    }

    public function deleteConfirmed(NetworkInfrastructureService $service)
    {
        $pop = Pop::query()->findOrFail($this->popId);
        Gate::authorize('delete', $pop);

        try {
            $name = $pop->name;
            $service->deletePop($pop, Auth::user(), $this->deleteOptions);
            $this->resetDeletePlan();
            session()->flash('status', "POP {$name} berhasil dihapus.");

            return redirect()->route('pops.index');
        } catch (DomainException $exception) {
            $this->deleteModalError = $exception->getMessage();
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());

            return null;
        }
    }

    public function render()
    {
        $pop = Pop::query()
            ->with('area:id,name,code')
            ->withCount(['olts', 'pons'])
            ->findOrFail($this->popId);

        Gate::authorize('view', $pop);

        $olts = $pop->olts()
            ->withCount('pons')
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.pops.show', [
            'pop' => $pop,
            'olts' => $olts,
            'canManage' => Gate::allows('update', $pop),
        ])->layout('components.layouts.app', [
            'title' => 'Detail POP',
            'pageTitle' => $pop->name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'POP', 'url' => route('pops.index')],
                ['label' => $pop->name],
            ],
        ]);
    }
}
