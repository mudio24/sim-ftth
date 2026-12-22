<?php

namespace App\Livewire\Olts;

use App\Livewire\Concerns\HasNetworkDeleteModal;
use App\Models\Customer;
use App\Models\Olt;
use App\Services\NetworkDeletionService;
use App\Services\NetworkInfrastructureService;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithPagination;

class Show extends Component
{
    use HasNetworkDeleteModal, WithPagination;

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

    protected function resolveDeleteTarget(): ?Model
    {
        return $this->confirmingDelete ? Olt::query()->find($this->oltId) : null;
    }

    public function confirmDelete(NetworkDeletionService $deletionService): void
    {
        $olt = Olt::query()->findOrFail($this->oltId);
        Gate::authorize('delete', $olt);
        $this->confirmingDelete = true;
        $this->errorMessage = null;
        $this->prepareDeletePlan($olt, $deletionService);
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
        $this->resetDeletePlan();
    }

    public function deleteConfirmed(NetworkInfrastructureService $service)
    {
        $olt = Olt::query()->findOrFail($this->oltId);
        Gate::authorize('delete', $olt);

        try {
            $name = $olt->name;
            $service->deleteOlt($olt, Auth::user(), $this->deleteOptions);
            $this->resetDeletePlan();
            session()->flash('status', "OLT {$name} berhasil dihapus.");

            return redirect()->route('olts.index');
        } catch (DomainException $exception) {
            $this->deleteModalError = $exception->getMessage();
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());

            return null;
        }
    }

    #[On('quick-customer-added')]
    public function refreshAfterQuickAdd(): void
    {
        // Trigger re-render so connected customer count refreshes immediately
    }

    public function render()
    {
        $olt = Olt::query()
            ->with(['area:id,name,code', 'pop:id,name,code'])
            ->withCount(['pons', 'odps'])
            ->findOrFail($this->oltId);

        Gate::authorize('view', $olt);

        $pons = $olt->pons()
            ->withCount('odps')
            ->orderBy('pon_number')
            ->paginate(10);

        $connectedCustomersCount = Customer::query()
            ->whereHas('odpPort.odp.pon', fn ($query) => $query->where('olt_id', $olt->id))
            ->count();

        return view('livewire.olts.show', [
            'olt' => $olt,
            'pons' => $pons,
            'connectedCustomersCount' => $connectedCustomersCount,
            'canManage' => Gate::allows('update', $olt),
            'canManageCustomers' => Gate::allows('create', Customer::class),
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
