<?php

namespace App\Livewire\Customers;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Models\Area;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Services\CustomerConnectionService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ManageConnection extends Component
{
    #[Locked]
    public int $customerId;

    public string $areaId = '';

    public string $oltId = '';

    public string $ponId = '';

    public string $odpId = '';

    public string $portId = '';

    public string $reason = '';

    public string $notes = '';

    public string $disconnectStatus = 'inactive';

    public string $disconnectReason = '';

    public string $disconnectNotes = '';

    public ?string $errorMessage = null;

    public function mount(Customer $customer): void
    {
        Gate::authorize('manageConnection', $customer);
        $this->customerId = $customer->id;
        $this->areaId = (string) $customer->area_id;
    }

    public function updatedAreaId(): void
    {
        $this->oltId = '';
        $this->ponId = '';
        $this->odpId = '';
        $this->portId = '';
    }

    public function updatedOltId(): void
    {
        $this->ponId = '';
        $this->odpId = '';
        $this->portId = '';
    }

    public function updatedPonId(): void
    {
        $this->odpId = '';
        $this->portId = '';
    }

    public function updatedOdpId(): void
    {
        $this->portId = '';
    }

    public function saveConnection(CustomerConnectionService $service)
    {
        $customer = Customer::query()->findOrFail($this->customerId);
        Gate::authorize('manageConnection', $customer);
        $this->errorMessage = null;

        $validated = $this->validate([
            'areaId' => ['required', 'integer', Rule::exists('areas', 'id')],
            'oltId' => ['required', 'integer', Rule::exists('olts', 'id')],
            'ponId' => ['required', 'integer', Rule::exists('pons', 'id')],
            'odpId' => ['required', 'integer', Rule::exists('odps', 'id')],
            'portId' => ['required', 'integer', Rule::exists('odp_ports', 'id')],
            'reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'areaId.required' => 'Wilayah wajib dipilih.',
            'oltId.required' => 'OLT wajib dipilih.',
            'ponId.required' => 'PON wajib dipilih.',
            'odpId.required' => 'ODP wajib dipilih.',
            'portId.required' => 'Port ODP wajib dipilih.',
        ]);

        $port = OdpPort::query()->findOrFail((int) $validated['portId']);

        try {
            if ($customer->odp_port_id !== null) {
                $service->move($customer, $port, $validated['reason'] ?? null, $validated['notes'] ?? null, Auth::user());
                session()->flash('status', 'Koneksi pelanggan berhasil dipindahkan ke port baru.');
            } else {
                $service->connect($customer, $port, $validated['reason'] ?? null, $validated['notes'] ?? null, Auth::user());
                session()->flash('status', 'Pelanggan berhasil dihubungkan ke port ODP.');
            }

            return redirect()->route('customers.show', $customer);
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();

            return null;
        }
    }

    public function disconnect(CustomerConnectionService $service)
    {
        $customer = Customer::query()->findOrFail($this->customerId);
        Gate::authorize('manageConnection', $customer);
        $this->errorMessage = null;

        $targetStatus = CustomerStatus::tryFrom($this->disconnectStatus);
        if (! $targetStatus || $targetStatus === CustomerStatus::Active) {
            $this->errorMessage = 'Status tujuan pemutusan harus nonaktif, terisolir, atau pending.';

            return null;
        }

        try {
            $service->disconnect($customer, $targetStatus, $this->disconnectReason, $this->disconnectNotes, Auth::user());
            session()->flash('status', "Koneksi pelanggan diputus (status: {$targetStatus->label()}).");

            return redirect()->route('customers.show', $customer);
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();

            return null;
        }
    }

    public function render()
    {
        $customer = Customer::query()
            ->with([
                'area:id,name,code',
                'odpPort:id,odp_id,port_number,status',
                'odpPort.odp:id,pon_id,name,code',
                'odpPort.odp.pon:id,olt_id,pon_number',
                'odpPort.odp.pon.olt:id,area_id,name',
            ])
            ->findOrFail($this->customerId);

        Gate::authorize('manageConnection', $customer);

        $areas = Area::query()->orderBy('name')->get(['id', 'name', 'code']);

        $olts = $this->areaId !== ''
            ? Olt::query()->where('area_id', (int) $this->areaId)->orderBy('name')->get(['id', 'name', 'code'])
            : collect();

        $pons = $this->oltId !== ''
            ? Pon::query()->where('olt_id', (int) $this->oltId)->orderBy('pon_number')->get(['id', 'pon_number', 'label'])
            : collect();

        $odps = $this->ponId !== ''
            ? Odp::query()
                ->where('pon_id', (int) $this->ponId)
                ->where('status', OdpStatus::Active)
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
            : collect();

        $ports = $this->odpId !== ''
            ? OdpPort::query()
                ->where('odp_id', (int) $this->odpId)
                ->where('status', OdpPortStatus::Available)
                ->orderBy('port_number')
                ->get(['id', 'port_number', 'status'])
            : collect();

        $isMoving = $customer->odp_port_id !== null;
        $pageTitle = $isMoving ? 'Pindah port / ODP' : 'Hubungkan ke port ODP';

        return view('livewire.customers.manage-connection', [
            'customer' => $customer,
            'areas' => $areas,
            'olts' => $olts,
            'pons' => $pons,
            'odps' => $odps,
            'ports' => $ports,
            'isMoving' => $isMoving,
        ])->layout('components.layouts.app', [
            'title' => $pageTitle,
            'pageTitle' => $pageTitle,
            'tabTitle' => ($isMoving ? 'Pindah Port: ' : 'Port: ').$customer->name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pelanggan', 'url' => route('customers.index')],
                ['label' => $customer->name, 'url' => route('customers.show', $customer)],
                ['label' => $pageTitle],
            ],
        ]);
    }
}
