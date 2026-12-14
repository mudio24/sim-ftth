<?php

namespace App\Livewire\Odps;

use App\Enums\OdpPortStatus;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Services\OdpCapacityService;
use App\Services\OdpService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ManagePorts extends Component
{
    #[Locked]
    public int $odpId;

    public int $targetCapacity = 0;

    public ?int $selectedPortId = null;

    public string $portNotes = '';

    public ?string $errorMessage = null;

    public function mount(Odp $odp): void
    {
        Gate::authorize('view', $odp);
        $this->odpId = $odp->id;
        $this->targetCapacity = $odp->ports()->count();
    }

    public function selectPort(int $portId): void
    {
        $port = OdpPort::query()->where('odp_id', $this->odpId)->findOrFail($portId);
        $this->selectedPortId = $port->id;
        $this->portNotes = (string) ($port->notes ?? '');
        $this->errorMessage = null;
    }

    public function cancelPortSelection(): void
    {
        $this->reset(['selectedPortId', 'portNotes', 'errorMessage']);
    }

    public function changePortStatus(int $portId, string $targetStatusValue, OdpService $service): void
    {
        $odp = Odp::query()->findOrFail($this->odpId);
        $port = OdpPort::query()->where('odp_id', $odp->id)->findOrFail($portId);

        $targetStatus = OdpPortStatus::tryFrom($targetStatusValue);
        if (! $targetStatus) {
            return;
        }

        if ($targetStatus === OdpPortStatus::Damaged) {
            Gate::authorize('reportDamagedPort', $odp);
        } else {
            Gate::authorize('managePorts', $odp);
        }

        $notes = $this->selectedPortId === $portId ? $this->portNotes : $port->notes;

        try {
            $updated = $service->updatePortStatus($port, $targetStatus, $notes, Auth::user());
            $this->reset(['selectedPortId', 'portNotes', 'errorMessage']);
            $this->dispatch('toast', type: 'success', message: "Status Port {$updated->port_number} diubah menjadi {$updated->status->label()}.");
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function updateCapacity(OdpService $service): void
    {
        $odp = Odp::query()->findOrFail($this->odpId);
        Gate::authorize('managePorts', $odp);

        $validated = $this->validate([
            'targetCapacity' => ['required', 'integer', 'min:0', 'max:128'],
        ], [
            'targetCapacity.min' => 'Kapasitas minimal 0.',
            'targetCapacity.max' => 'Kapasitas maksimal 128.',
        ]);

        try {
            $service->syncPortCapacity($odp, (int) $validated['targetCapacity'], Auth::user());
            $this->errorMessage = null;
            $this->dispatch('toast', type: 'success', message: 'Kapasitas port ODP berhasil diperbarui.');
        } catch (DomainException $exception) {
            $this->targetCapacity = $odp->ports()->count();
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function render(OdpCapacityService $capacityService)
    {
        $odp = Odp::query()
            ->with([
                'pon:id,olt_id,pon_number,label',
                'pon.olt:id,area_id,name,code',
                'pon.olt.area:id,name,code',
                'ports' => fn ($query) => $query->with('customer:id,odp_port_id,name,status')->orderBy('port_number'),
                'capacityHistories' => fn ($query) => $query->with('recordedBy:id,name')->latest('recorded_at')->limit(10),
            ])
            ->findOrFail($this->odpId);

        Gate::authorize('view', $odp);

        $capacity = $capacityService->calculateForOdp($odp);

        return view('livewire.odps.manage-ports', [
            'odp' => $odp,
            'capacity' => $capacity,
            'canManagePorts' => Gate::allows('managePorts', $odp),
            'canReportDamaged' => Gate::allows('reportDamagedPort', $odp),
        ])->layout('components.layouts.app', [
            'title' => 'Manajemen Port ODP',
            'pageTitle' => 'Port '.$odp->name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'ODP', 'url' => route('odps.index')],
                ['label' => $odp->name, 'url' => route('odps.show', $odp)],
                ['label' => 'Manajemen Port'],
            ],
        ]);
    }
}
