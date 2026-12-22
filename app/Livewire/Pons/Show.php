<?php

namespace App\Livewire\Pons;

use App\Livewire\Concerns\HasNetworkDeleteModal;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\Pon;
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
    public int $ponId;

    public bool $confirmingDelete = false;

    public ?string $errorMessage = null;

    public function mount(Pon $pon): void
    {
        Gate::authorize('view', $pon);
        $this->ponId = $pon->id;
    }

    public function toggleStatus(NetworkInfrastructureService $service): void
    {
        $pon = Pon::query()->findOrFail($this->ponId);
        Gate::authorize('update', $pon);

        $updated = $service->togglePonStatus($pon, Auth::user());
        $this->errorMessage = null;

        $this->dispatch('toast', type: 'success', message: $updated->is_active
            ? "PON {$updated->pon_number} diaktifkan."
            : "PON {$updated->pon_number} dinonaktifkan.");
    }

    protected function resolveDeleteTarget(): ?Model
    {
        return $this->confirmingDelete ? Pon::query()->find($this->ponId) : null;
    }

    public function confirmDelete(NetworkDeletionService $deletionService): void
    {
        $pon = Pon::query()->findOrFail($this->ponId);
        Gate::authorize('delete', $pon);
        $this->confirmingDelete = true;
        $this->errorMessage = null;
        $this->prepareDeletePlan($pon, $deletionService);
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
        $this->resetDeletePlan();
    }

    public function deleteConfirmed(NetworkInfrastructureService $service)
    {
        $pon = Pon::query()->findOrFail($this->ponId);
        Gate::authorize('delete', $pon);

        try {
            $ponNumber = $pon->pon_number;
            $service->deletePon($pon, Auth::user(), $this->deleteOptions);
            $this->resetDeletePlan();
            session()->flash('status', "PON {$ponNumber} berhasil dihapus.");

            return redirect()->route('pons.index');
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
        // Trigger re-render so optical history and counts refresh immediately
    }

    public function render()
    {
        $pon = Pon::query()
            ->with(['olt:id,area_id,name,code,is_active', 'olt.area:id,name,code'])
            ->withCount('odps')
            ->findOrFail($this->ponId);

        Gate::authorize('view', $pon);

        $odps = $pon->odps()
            ->with('area:id,name')
            ->withCount('ports')
            ->orderBy('name')
            ->paginate(10);

        $opticalHistories = $pon->opticalPowerHistories()
            ->with(['odp:id,name,code', 'customer:id,name', 'recordedBy:id,name'])
            ->limit(15)
            ->get();

        $displayTitle = 'PON '.$pon->pon_number.($pon->label ? ' — '.$pon->label : '');

        return view('livewire.pons.show', [
            'pon' => $pon,
            'odps' => $odps,
            'opticalHistories' => $opticalHistories,
            'canManage' => Gate::allows('update', $pon),
            'canManageOdp' => Gate::allows('create', Odp::class),
            'canManageCustomers' => Gate::allows('create', Customer::class),
            'displayTitle' => $displayTitle,
        ])->layout('components.layouts.app', [
            'title' => 'Detail PON',
            'pageTitle' => $displayTitle,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'PON', 'url' => route('pons.index')],
                ['label' => $displayTitle],
            ],
        ]);
    }
}
