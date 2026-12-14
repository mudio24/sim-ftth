<?php

namespace App\Livewire\Olts;

use App\Models\Olt;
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
    public int $oltId;

    public bool $confirmingDelete = false;

    public ?string $errorMessage = null;

    public function mount(Olt $olt): void
    {
        Gate::authorize('view', $olt);
        $this->oltId = $olt->id;
    }

    public function toggleStatus(NetworkInfrastructureService $service): void
    {
        $olt = Olt::query()->findOrFail($this->oltId);
        Gate::authorize('update', $olt);

        $updated = $service->toggleOltStatus($olt, Auth::user());
        $this->errorMessage = null;

        $this->dispatch('toast', type: 'success', message: $updated->is_active
            ? "OLT {$updated->name} diaktifkan."
            : "OLT {$updated->name} dinonaktifkan.");
    }

    public function confirmDelete(): void
    {
        $olt = Olt::query()->findOrFail($this->oltId);
        Gate::authorize('delete', $olt);
        $this->confirmingDelete = true;
        $this->errorMessage = null;
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
    }

    public function deleteConfirmed(NetworkInfrastructureService $service)
    {
        $olt = Olt::query()->findOrFail($this->oltId);
        Gate::authorize('delete', $olt);

        try {
            $name = $olt->name;
            $service->deleteOlt($olt, Auth::user());
            session()->flash('status', "OLT {$name} berhasil dihapus.");

            return redirect()->route('olts.index');
        } catch (DomainException $exception) {
            $this->confirmingDelete = false;
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());

            return null;
        }
    }

    public function render()
    {
        $olt = Olt::query()
            ->with('area:id,name,code')
            ->withCount(['pons', 'odps'])
            ->findOrFail($this->oltId);

        Gate::authorize('view', $olt);

        $pons = $olt->pons()
            ->withCount('odps')
            ->orderBy('pon_number')
            ->paginate(10);

        return view('livewire.olts.show', [
            'olt' => $olt,
            'pons' => $pons,
            'canManage' => Gate::allows('update', $olt),
        ])->layout('components.layouts.app', [
            'title' => 'Detail OLT',
            'pageTitle' => $olt->name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'OLT', 'url' => route('olts.index')],
                ['label' => $olt->name],
            ],
        ]);
    }
}
