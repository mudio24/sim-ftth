<?php

namespace App\Livewire\Odcs;

use App\Livewire\Concerns\HasNetworkDeleteModal;
use App\Models\Odc;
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
    public int $odcId;

    public bool $confirmingDelete = false;

    public ?string $errorMessage = null;

    public function mount(Odc $odc): void
    {
        Gate::authorize('view', $odc);
        $this->odcId = $odc->id;
    }

    protected function resolveDeleteTarget(): ?Model
    {
        return $this->confirmingDelete ? Odc::query()->find($this->odcId) : null;
    }

    public function confirmDelete(NetworkDeletionService $deletionService): void
    {
        $odc = Odc::query()->findOrFail($this->odcId);
        Gate::authorize('delete', $odc);
        $this->confirmingDelete = true;
        $this->errorMessage = null;
        $this->prepareDeletePlan($odc, $deletionService);
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
        $this->resetDeletePlan();
    }

    public function deleteConfirmed(NetworkInfrastructureService $service)
    {
        $odc = Odc::query()->findOrFail($this->odcId);
        Gate::authorize('delete', $odc);

        try {
            $name = $odc->name;
            $service->deleteOdc($odc, Auth::user(), $this->deleteOptions);
            $this->resetDeletePlan();
            session()->flash('status', "ODC {$name} berhasil dihapus.");

            return redirect()->route('odcs.index');
        } catch (DomainException $exception) {
            $this->deleteModalError = $exception->getMessage();
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());

            return null;
        }
    }

    public function render()
    {
        $odc = Odc::query()
            ->with([
                'area:id,name,code',
                'village:id,name,district',
                'pon:id,olt_id,pon_number,label,sfp_type,sfp_tx_power_dbm',
                'pon.olt:id,area_id,pop_id,name,code',
                'pon.olt.pop:id,name,code',
            ])
            ->withCount('odps')
            ->findOrFail($this->odcId);

        Gate::authorize('view', $odc);

        $odps = $odc->odps()
            ->withCount('ports')
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.odcs.show', [
            'odc' => $odc,
            'odps' => $odps,
            'canManage' => Gate::allows('update', $odc),
        ])->layout('components.layouts.app', [
            'title' => 'Detail ODC',
            'pageTitle' => $odc->name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'ODC', 'url' => route('odcs.index')],
                ['label' => $odc->name],
            ],
        ]);
    }
}
