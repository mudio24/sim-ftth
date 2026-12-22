<?php

namespace App\Livewire\Components;

use App\Enums\CustomerStatus;
use App\Enums\OdpPortStatus;
use App\Enums\OdpStatus;
use App\Models\AreaVillage;
use App\Models\Customer;
use App\Models\Odp;
use App\Models\OdpPort;
use App\Models\Olt;
use App\Models\Pon;
use App\Services\CustomerConnectionService;
use App\Services\OpticalPowerService;
use App\Support\CoordinateParser;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class QuickAddCustomerModal extends Component
{
    #[Locked]
    public ?int $oltId = null;

    #[Locked]
    public ?int $ponId = null;

    public bool $open = false;

    public string $selectedPonId = '';

    public string $selectedOdpId = '';

    public string $selectedPortId = '';

    public string $areaVillageId = '';

    public string $name = '';

    public string $phone = '';

    public string $address = '';

    public string $coordinates = '';

    public string $servicePackage = '';

    public string $onuSerialNumber = '';

    public string $onuType = '';

    public string $rxPowerDbm = '';

    public string $notes = '';

    public ?string $errorMessage = null;

    public function mount(?int $oltId = null, ?int $ponId = null): void
    {
        if ($ponId !== null) {
            $pon = Pon::query()->findOrFail($ponId);
            $this->ponId = $pon->id;
            $this->oltId = $pon->olt_id;
            $this->selectedPonId = (string) $pon->id;

            return;
        }

        if ($oltId !== null) {
            $olt = Olt::query()->findOrFail($oltId);
            $this->oltId = $olt->id;
        }
    }

    #[On('open-quick-add-customer')]
    public function openModal(?int $odpId = null): void
    {
        Gate::authorize('create', Customer::class);

        $this->resetForm();
        $this->open = true;

        if ($odpId !== null) {
            $odp = Odp::query()
                ->where('status', OdpStatus::Active)
                ->when($this->ponId !== null, fn ($q) => $q->where('pon_id', $this->ponId))
                ->when($this->ponId === null && $this->oltId !== null, fn ($q) => $q->whereHas('pon', fn ($pq) => $pq->where('olt_id', $this->oltId)))
                ->find($odpId);

            if ($odp) {
                $this->selectedPonId = (string) $odp->pon_id;
                $this->selectedOdpId = (string) $odp->id;
                $this->areaVillageId = $odp->area_village_id !== null ? (string) $odp->area_village_id : '';
            }
        }
    }

    public function closeModal(): void
    {
        $this->open = false;
        $this->resetValidation();
        $this->errorMessage = null;
    }

    public function updatedSelectedPonId(): void
    {
        $this->selectedOdpId = '';
        $this->selectedPortId = '';
        $this->errorMessage = null;
    }

    public function updatedSelectedOdpId(): void
    {
        $this->selectedPortId = '';
        $this->errorMessage = null;

        if ($this->selectedOdpId !== '' && $this->areaVillageId === '') {
            $villageId = Odp::query()->whereKey((int) $this->selectedOdpId)->value('area_village_id');
            if ($villageId !== null) {
                $this->areaVillageId = (string) $villageId;
            }
        }
    }

    public function save(CustomerConnectionService $connectionService, OpticalPowerService $opticalPowerService): void
    {
        Gate::authorize('create', Customer::class);
        $this->errorMessage = null;

        $olt = $this->resolveLockedOlt();
        if (! $olt) {
            $this->errorMessage = 'Konteks OLT/PON tidak ditemukan.';

            return;
        }

        $effectivePonId = $this->ponId !== null ? $this->ponId : ($this->selectedPonId !== '' ? (int) $this->selectedPonId : null);
        $name = trim($this->name);
        $phone = trim($this->phone);
        $address = trim($this->address);
        $servicePackage = trim($this->servicePackage);
        $onuSerial = trim($this->onuSerialNumber);
        $onuType = trim($this->onuType);
        $rxPower = str_replace(',', '.', trim($this->rxPowerDbm));
        $notes = trim($this->notes);

        $coordinateErrors = [];
        try {
            $parsedCoordinates = CoordinateParser::parse($this->coordinates);
        } catch (ValidationException $exception) {
            $coordinateErrors = $exception->errors();
            $parsedCoordinates = ['latitude' => null, 'longitude' => null];
        }

        $validator = Validator::make([
            'pon_id' => $effectivePonId,
            'odp_id' => $this->selectedOdpId !== '' ? (int) $this->selectedOdpId : null,
            'port_id' => $this->selectedPortId !== '' ? (int) $this->selectedPortId : null,
            'area_village_id' => $this->areaVillageId !== '' ? (int) $this->areaVillageId : null,
            'name' => $name,
            'phone' => $phone !== '' ? $phone : null,
            'address' => $address,
            'latitude' => $parsedCoordinates['latitude'],
            'longitude' => $parsedCoordinates['longitude'],
            'service_package' => $servicePackage !== '' ? $servicePackage : null,
            'onu_serial_number' => $onuSerial !== '' ? $onuSerial : null,
            'onu_type' => $onuType !== '' ? $onuType : null,
            'rx_power_dbm' => $rxPower !== '' ? $rxPower : null,
            'notes' => $notes !== '' ? $notes : null,
        ], [
            'pon_id' => [
                'required',
                'integer',
                Rule::exists('pons', 'id')->where(fn ($query) => $query->where('olt_id', $olt->id)),
            ],
            'odp_id' => [
                'required',
                'integer',
                Rule::exists('odps', 'id')->where(fn ($query) => $query
                    ->where('pon_id', (int) $effectivePonId)
                    ->where('status', OdpStatus::Active->value)),
            ],
            'port_id' => [
                'required',
                'integer',
                Rule::exists('odp_ports', 'id')->where(fn ($query) => $query->where('odp_id', (int) $this->selectedOdpId)),
            ],
            'area_village_id' => [
                'nullable',
                'integer',
                Rule::exists('area_villages', 'id')->where(fn ($query) => $query->where('area_id', $olt->area_id)),
            ],
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:32'],
            'address' => ['required', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'service_package' => ['nullable', 'string', 'max:255'],
            'onu_serial_number' => ['nullable', 'string', 'max:100'],
            'onu_type' => ['nullable', 'string', 'max:100'],
            'rx_power_dbm' => ['nullable', 'numeric', 'between:-60,10'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [
            'pon_id.required' => 'PON wajib dipilih.',
            'pon_id.exists' => 'PON tidak termasuk pada OLT ini.',
            'odp_id.required' => 'ODP tujuan wajib dipilih.',
            'odp_id.exists' => 'ODP yang dipilih tidak valid atau sedang tidak aktif pada PON ini.',
            'port_id.required' => 'Port ODP tersedia wajib dipilih.',
            'port_id.exists' => 'Port yang dipilih tidak termasuk pada ODP ini.',
            'area_village_id.exists' => 'Desa yang dipilih tidak termasuk pada wilayah OLT ini.',
            'name.required' => 'Nama lengkap pelanggan wajib diisi.',
            'address.required' => 'Alamat pemasangan wajib diisi.',
            'rx_power_dbm.numeric' => 'Nilai RX ONU harus berupa angka dBm.',
            'rx_power_dbm.between' => 'Nilai RX ONU harus berada di antara -60 sampai 10 dBm.',
        ]);

        if ($coordinateErrors !== []) {
            $validator->after(function ($v) use ($coordinateErrors): void {
                foreach ($coordinateErrors as $field => $messages) {
                    foreach ($messages as $message) {
                        $v->errors()->add($field, $message);
                    }
                }
            });
        }

        $validated = $validator->validate();
        $actor = Auth::user();
        $sourceLabel = $this->ponId !== null ? 'detail PON' : 'detail OLT';

        try {
            $createdCustomer = DB::transaction(function () use ($validated, $olt, $actor, $sourceLabel, $connectionService, $opticalPowerService): Customer {
                $port = OdpPort::query()->with('odp')->findOrFail((int) $validated['port_id']);

                $customer = $connectionService->saveCustomer(null, [
                    'area_id' => $port->odp?->area_id ?? $olt->area_id,
                    'area_village_id' => $validated['area_village_id'] ?? $port->odp?->area_village_id,
                    'name' => $validated['name'],
                    'phone' => $validated['phone'],
                    'email' => null,
                    'address' => $validated['address'],
                    'latitude' => $validated['latitude'],
                    'longitude' => $validated['longitude'],
                    'service_package' => $validated['service_package'],
                    'status' => CustomerStatus::Pending->value,
                    'installed_at' => now()->toDateString(),
                    'onu_serial_number' => $validated['onu_serial_number'],
                    'onu_type' => $validated['onu_type'],
                    'rx_power_dbm' => $validated['rx_power_dbm'],
                    'mac_address' => null,
                    'notes' => $validated['notes'],
                ], $actor);

                $connected = $connectionService->connect(
                    $customer,
                    $port,
                    "Pemasangan langsung dari {$sourceLabel}",
                    $validated['notes'],
                    $actor,
                );

                if ($validated['rx_power_dbm'] !== null) {
                    $opticalPowerService->recordMeasurement([
                        'pon_id' => (int) $validated['pon_id'],
                        'odp_id' => (int) $validated['odp_id'],
                        'odp_port_id' => $port->id,
                        'customer_id' => $connected->id,
                        'customer_rx_dbm' => $validated['rx_power_dbm'],
                        'onu_type' => $validated['onu_type'],
                        'source' => 'manual',
                        'notes' => $validated['notes'] ?? "Input cepat dari {$sourceLabel}",
                    ], $actor, true);
                }

                return $connected;
            });

            $this->open = false;
            $this->resetForm();
            $this->dispatch('quick-customer-added', customerId: $createdCustomer->id);
            $this->dispatch('toast', type: 'success', message: "Pelanggan {$createdCustomer->name} berhasil ditambahkan dan dihubungkan ke port ODP.");
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();
        }
    }

    private function resolveLockedOlt(): ?Olt
    {
        if ($this->ponId !== null) {
            return Pon::query()->with('olt.area')->find($this->ponId)?->olt;
        }

        if ($this->oltId !== null) {
            return Olt::query()->with('area')->find($this->oltId);
        }

        return null;
    }

    private function resetForm(): void
    {
        $this->resetValidation();
        $this->reset([
            'selectedOdpId',
            'selectedPortId',
            'areaVillageId',
            'name',
            'phone',
            'address',
            'coordinates',
            'servicePackage',
            'onuSerialNumber',
            'onuType',
            'rxPowerDbm',
            'notes',
            'errorMessage',
        ]);
        $this->selectedPonId = $this->ponId !== null ? (string) $this->ponId : '';
    }

    public function render()
    {
        $olt = $this->open ? $this->resolveLockedOlt() : null;
        $lockedPon = ($this->open && $this->ponId !== null) ? Pon::query()->find($this->ponId) : null;

        $pons = ($this->open && $olt && $this->ponId === null)
            ? Pon::query()->where('olt_id', $olt->id)->orderBy('pon_number')->get(['id', 'pon_number', 'label'])
            : collect();

        $activePonId = $this->ponId !== null
            ? $this->ponId
            : ($this->selectedPonId !== '' ? (int) $this->selectedPonId : null);

        $odps = ($this->open && $activePonId !== null)
            ? Odp::query()
                ->where('pon_id', $activePonId)
                ->where('status', OdpStatus::Active)
                ->withCount(['ports as available_ports_count' => fn ($q) => $q->where('status', OdpPortStatus::Available)])
                ->get(['id', 'name', 'code', 'area_village_id'])
                ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
                ->values()
            : collect();

        $ports = ($this->open && $this->selectedOdpId !== '')
            ? OdpPort::query()
                ->where('odp_id', (int) $this->selectedOdpId)
                ->where('status', OdpPortStatus::Available)
                ->orderBy('port_number')
                ->get(['id', 'port_number', 'status'])
            : collect();

        $villages = ($this->open && $olt)
            ? AreaVillage::query()->where('area_id', $olt->area_id)->orderBy('name')->get(['id', 'name', 'district'])
            : collect();

        return view('livewire.components.quick-add-customer-modal', [
            'olt' => $olt,
            'lockedPon' => $lockedPon,
            'pons' => $pons,
            'odps' => $odps,
            'ports' => $ports,
            'villages' => $villages,
        ]);
    }
}
