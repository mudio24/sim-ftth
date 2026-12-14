<?php

namespace App\Livewire\Customers;

use App\Enums\CustomerStatus;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\Olt;
use App\Models\Pon;
use App\Services\CustomerConnectionService;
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

    #[Url(except: 'all')]
    public string $status = 'all';

    #[Url(except: '')]
    public string $areaId = '';

    #[Url(except: '')]
    public string $oltId = '';

    #[Url(except: '')]
    public string $ponId = '';

    #[Url(except: '')]
    public string $odpId = '';

    public ?int $confirmingDeactivateId = null;

    public string $confirmingDeactivateName = '';

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function updatedAreaId(): void
    {
        $this->oltId = '';
        $this->ponId = '';
        $this->odpId = '';
        $this->resetPage();
    }

    public function updatedOltId(): void
    {
        $this->ponId = '';
        $this->odpId = '';
        $this->resetPage();
    }

    public function updatedPonId(): void
    {
        $this->odpId = '';
        $this->resetPage();
    }

    public function updatedOdpId(): void
    {
        $this->resetPage();
    }

    public function confirmDeactivate(int $customerId): void
    {
        $customer = Customer::query()->findOrFail($customerId);
        Gate::authorize('deactivate', $customer);

        $this->confirmingDeactivateId = $customer->id;
        $this->confirmingDeactivateName = $customer->name;
        $this->errorMessage = null;
    }

    public function cancelDeactivate(): void
    {
        $this->reset(['confirmingDeactivateId', 'confirmingDeactivateName']);
    }

    public function deactivateConfirmed(CustomerConnectionService $service): void
    {
        if ($this->confirmingDeactivateId === null) {
            return;
        }

        $customer = Customer::query()->findOrFail($this->confirmingDeactivateId);
        Gate::authorize('deactivate', $customer);

        try {
            $name = $customer->name;
            $service->disconnect(
                $customer,
                CustomerStatus::Inactive,
                'Penonaktifan pelanggan',
                null,
                Auth::user()
            );
            $this->reset(['confirmingDeactivateId', 'confirmingDeactivateName', 'errorMessage']);
            $this->dispatch('toast', type: 'success', message: "Pelanggan {$name} berhasil dinonaktifkan.");
        } catch (DomainException $exception) {
            $this->reset(['confirmingDeactivateId', 'confirmingDeactivateName']);
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function render()
    {
        Gate::authorize('viewAny', Customer::class);

        $customers = Customer::query()
            ->with([
                'area:id,name,code',
                'odpPort:id,odp_id,port_number,status',
                'odpPort.odp:id,pon_id,name,code',
                'odpPort.odp.pon:id,olt_id,pon_number',
                'odpPort.odp.pon.olt:id,area_id,name',
            ])
            ->search($this->search)
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->when($this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->when($this->oltId !== '', function ($query): void {
                $oltId = (int) $this->oltId;
                $query->whereHas('odpPort.odp.pon', fn ($ponQuery) => $ponQuery->where('olt_id', $oltId));
            })
            ->when($this->ponId !== '', function ($query): void {
                $ponId = (int) $this->ponId;
                $query->whereHas('odpPort.odp', fn ($odpQuery) => $odpQuery->where('pon_id', $ponId));
            })
            ->when($this->odpId !== '', function ($query): void {
                $odpId = (int) $this->odpId;
                $query->whereHas('odpPort', fn ($portQuery) => $portQuery->where('odp_id', $odpId));
            })
            ->orderBy('name')
            ->paginate(15);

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
            ->get(['id', 'olt_id', 'pon_number']);
        $odps = Odp::query()
            ->when($this->ponId !== '', fn ($query) => $query->where('pon_id', (int) $this->ponId))
            ->when($this->ponId === '' && $this->oltId !== '', function ($query): void {
                $oltId = (int) $this->oltId;
                $query->whereHas('pon', fn ($ponQuery) => $ponQuery->where('olt_id', $oltId));
            })
            ->when($this->ponId === '' && $this->oltId === '' && $this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->orderBy('name')
            ->get(['id', 'name', 'code']);

        return view('livewire.customers.index', [
            'customers' => $customers,
            'areas' => $areas,
            'olts' => $olts,
            'pons' => $pons,
            'odps' => $odps,
            'statuses' => CustomerStatus::cases(),
            'canManage' => Gate::allows('create', Customer::class),
        ])->layout('components.layouts.app', [
            'title' => 'Data Pelanggan',
            'pageTitle' => 'Manajemen pelanggan',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pelanggan'],
            ],
        ]);
    }
}
