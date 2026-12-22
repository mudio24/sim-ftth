<?php

namespace App\Livewire\Customers;

use App\Enums\CustomerStatus;
use App\Models\Area;
use App\Models\AreaVillage;
use App\Models\Customer;
use App\Models\Odc;
use App\Models\Odp;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\Pop;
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
    public string $villageId = '';

    #[Url(except: '')]
    public string $popId = '';

    #[Url(except: '')]
    public string $oltId = '';

    #[Url(except: '')]
    public string $ponId = '';

    #[Url(except: '')]
    public string $odcId = '';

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
        $this->villageId = '';
        $this->popId = '';
        $this->oltId = '';
        $this->ponId = '';
        $this->odcId = '';
        $this->odpId = '';
        $this->resetPage();
    }

    public function updatedVillageId(): void
    {
        $this->resetPage();
    }

    public function updatedPopId(): void
    {
        $this->oltId = '';
        $this->ponId = '';
        $this->odcId = '';
        $this->odpId = '';
        $this->resetPage();
    }

    public function updatedOltId(): void
    {
        $this->ponId = '';
        $this->odcId = '';
        $this->odpId = '';
        $this->resetPage();
    }

    public function updatedPonId(): void
    {
        $this->odcId = '';
        $this->odpId = '';
        $this->resetPage();
    }

    public function updatedOdcId(): void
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
                'village:id,name,district',
                'odpPort:id,odp_id,port_number,status',
                'odpPort.odp:id,pon_id,odc_id,area_village_id,name,code,latitude,longitude',
                'odpPort.odp.odc:id,name,code',
                'odpPort.odp.pon:id,olt_id,pon_number',
                'odpPort.odp.pon.olt:id,area_id,pop_id,name',
                'odpPort.odp.pon.olt.pop:id,name,code',
            ])
            ->search($this->search)
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->when($this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->when($this->villageId !== '', fn ($query) => $query->where('area_village_id', (int) $this->villageId))
            ->when($this->popId !== '', function ($query): void {
                $popId = (int) $this->popId;
                $query->whereHas('odpPort.odp.pon.olt', fn ($oltQuery) => $oltQuery->where('pop_id', $popId));
            })
            ->when($this->oltId !== '', function ($query): void {
                $oltId = (int) $this->oltId;
                $query->whereHas('odpPort.odp.pon', fn ($ponQuery) => $ponQuery->where('olt_id', $oltId));
            })
            ->when($this->ponId !== '', function ($query): void {
                $ponId = (int) $this->ponId;
                $query->whereHas('odpPort.odp', fn ($odpQuery) => $odpQuery->where('pon_id', $ponId));
            })
            ->when($this->odcId !== '', function ($query): void {
                $odcId = (int) $this->odcId;
                $query->whereHas('odpPort.odp', fn ($odpQuery) => $odpQuery->where('odc_id', $odcId));
            })
            ->when($this->odpId !== '', function ($query): void {
                $odpId = (int) $this->odpId;
                $query->whereHas('odpPort', fn ($portQuery) => $portQuery->where('odp_id', $odpId));
            })
            ->orderBy('name')
            ->paginate(15);

        $areas = Area::query()->orderBy('name')->get(['id', 'name', 'code']);
        $villages = $this->areaId !== ''
            ? AreaVillage::query()->where('area_id', (int) $this->areaId)->orderBy('name')->get(['id', 'name'])
            : collect();
        $pops = Pop::query()
            ->when($this->areaId !== '', fn ($q) => $q->where('area_id', (int) $this->areaId))
            ->orderBy('name')
            ->get(['id', 'name', 'code']);
        $olts = Olt::query()
            ->when($this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->when($this->popId !== '', fn ($query) => $query->where('pop_id', (int) $this->popId))
            ->get(['id', 'area_id', 'name', 'code'])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $pons = Pon::query()
            ->with('olt:id,name')
            ->when($this->oltId !== '', fn ($query) => $query->where('olt_id', (int) $this->oltId))
            ->when($this->oltId === '' && $this->popId !== '', fn ($query) => $query->whereHas('olt', fn ($oq) => $oq->where('pop_id', (int) $this->popId)))
            ->when($this->oltId === '' && $this->popId === '' && $this->areaId !== '', function ($query): void {
                $areaId = (int) $this->areaId;
                $query->whereHas('olt', fn ($oltQuery) => $oltQuery->where('area_id', $areaId));
            })
            ->orderBy('olt_id')
            ->orderBy('pon_number')
            ->get(['id', 'olt_id', 'pon_number'])
            ->sortBy(fn (Pon $p): string => ($p->olt?->name ?? '').'|'.str_pad((string) $p->pon_number, 6, '0', STR_PAD_LEFT), SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $odcs = Odc::query()
            ->when($this->ponId !== '', fn ($q) => $q->where('pon_id', (int) $this->ponId))
            ->when($this->ponId === '' && $this->oltId !== '', fn ($q) => $q->whereHas('pon', fn ($pq) => $pq->where('olt_id', (int) $this->oltId)))
            ->when($this->ponId === '' && $this->oltId === '' && $this->areaId !== '', fn ($q) => $q->where('area_id', (int) $this->areaId))
            ->get(['id', 'name', 'code'])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $odps = Odp::query()
            ->when($this->odcId !== '', fn ($query) => $query->where('odc_id', (int) $this->odcId))
            ->when($this->odcId === '' && $this->ponId !== '', fn ($query) => $query->where('pon_id', (int) $this->ponId))
            ->when($this->odcId === '' && $this->ponId === '' && $this->oltId !== '', function ($query): void {
                $oltId = (int) $this->oltId;
                $query->whereHas('pon', fn ($ponQuery) => $ponQuery->where('olt_id', $oltId));
            })
            ->when($this->odcId === '' && $this->ponId === '' && $this->oltId === '' && $this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->get(['id', 'name', 'code'])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('livewire.customers.index', [
            'customers' => $customers,
            'areas' => $areas,
            'villages' => $villages,
            'pops' => $pops,
            'olts' => $olts,
            'pons' => $pons,
            'odcs' => $odcs,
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
