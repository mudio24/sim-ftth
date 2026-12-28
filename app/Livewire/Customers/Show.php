<?php

namespace App\Livewire\Customers;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Services\CustomerConnectionService;
use App\Services\OpticalPowerService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithFileUploads;
use Livewire\WithPagination;

class Show extends Component
{
    use WithFileUploads, WithPagination;
    use WithPagination;

    #[Locked]
    public int $customerId;

    public bool $showDisconnectModal = false;

    public string $disconnectStatus = 'inactive';

    public string $disconnectReason = '';

    public string $disconnectNotes = '';

    public bool $showOpticalModal = false;

    public string $opticalOdpOut = '';

    public string $opticalCustomerRx = '';

    public string $opticalNotes = '';

    public ?string $errorMessage = null;

    public $ktpPhoto = null;

    public $housePhoto = null;

    public $registrationPhoto = null;

    public function mount(Customer $customer): void
    {
        Gate::authorize('view', $customer);
        $this->customerId = $customer->id;
    }

    public function openDisconnectModal(string $status = 'inactive'): void
    {
        $customer = Customer::query()->findOrFail($this->customerId);
        Gate::authorize('manageConnection', $customer);

        $this->disconnectStatus = in_array($status, ['inactive', 'isolated', 'pending'], true) ? $status : 'inactive';
        $this->disconnectReason = '';
        $this->disconnectNotes = '';
        $this->showDisconnectModal = true;
        $this->errorMessage = null;
    }

    public function closeDisconnectModal(): void
    {
        $this->showDisconnectModal = false;
    }

    public function disconnectConfirmed(CustomerConnectionService $service): void
    {
        $customer = Customer::query()->findOrFail($this->customerId);
        Gate::authorize('manageConnection', $customer);

        $targetStatus = CustomerStatus::tryFrom($this->disconnectStatus);
        if (! $targetStatus || $targetStatus === CustomerStatus::Active) {
            $this->errorMessage = 'Pilih status non-aktif, terisolir, atau pending.';

            return;
        }

        try {
            $service->disconnect(
                $customer,
                $targetStatus,
                $this->disconnectReason,
                $this->disconnectNotes,
                Auth::user()
            );
            $this->showDisconnectModal = false;
            $this->errorMessage = null;
            $this->dispatch('toast', type: 'success', message: "Status pelanggan diperbarui menjadi {$targetStatus->label()}.");
        } catch (DomainException $exception) {
            $this->showDisconnectModal = false;
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function openOpticalModal(): void
    {
        $customer = Customer::query()
            ->with(['odpPort.odp.pon'])
            ->findOrFail($this->customerId);
        Gate::authorize('update', $customer);

        $odp = $customer->odpPort?->odp;

        $this->opticalOdpOut = $odp?->out_power_dbm !== null ? (string) $odp->out_power_dbm : '';
        $this->opticalCustomerRx = $customer->rx_power_dbm !== null ? (string) $customer->rx_power_dbm : '';
        $this->opticalNotes = '';
        $this->showOpticalModal = true;
    }

    public function closeOpticalModal(): void
    {
        $this->showOpticalModal = false;
    }

    public function saveOpticalMeasurement(OpticalPowerService $opticalService): void
    {
        $customer = Customer::query()->with(['odpPort.odp.pon'])->findOrFail($this->customerId);
        Gate::authorize('update', $customer);

        $validated = validator([
            'opticalOdpOut' => $this->opticalOdpOut !== '' ? str_replace(',', '.', trim($this->opticalOdpOut)) : null,
            'opticalCustomerRx' => $this->opticalCustomerRx !== '' ? str_replace(',', '.', trim($this->opticalCustomerRx)) : null,
            'opticalNotes' => trim($this->opticalNotes) !== '' ? trim($this->opticalNotes) : null,
        ], [
            'opticalOdpOut' => ['nullable', 'numeric', 'between:-60,20'],
            'opticalCustomerRx' => ['required', 'numeric', 'between:-60,10'],
            'opticalNotes' => ['nullable', 'string', 'max:1000'],
        ], [
            'opticalCustomerRx.required' => 'Nilai redaman RX pelanggan (dBm) wajib diisi.',
        ])->validate();

        $opticalService->recordMeasurement([
            'customer_id' => $customer->id,
            'odp_out_dbm' => $validated['opticalOdpOut'],
            'customer_rx_dbm' => $validated['opticalCustomerRx'],
            'notes' => $validated['opticalNotes'],
            'source' => 'manual',
        ], Auth::user());

        $this->showOpticalModal = false;
        $this->dispatch('toast', type: 'success', message: 'Riwayat redaman optik berhasil dicatat.');
    }

    public function uploadPhoto(string $type, CustomerConnectionService $service): void
    {
        $meta = Customer::PHOTO_FIELDS[$type] ?? null;
        if ($meta === null) {
            return;
        }

        $customer = Customer::query()->findOrFail($this->customerId);
        Gate::authorize('update', $customer);

        $property = $meta['property'];
        $label = $meta['label'];

        $this->validate([
            $property => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ], [
            "{$property}.required" => "File {$label} wajib dipilih.",
            "{$property}.image" => "{$label} harus berupa gambar yang valid.",
            "{$property}.mimes" => "{$label} harus berformat JPG, JPEG, PNG, atau WEBP.",
            "{$property}.max" => "Ukuran {$label} maksimal 5 MB.",
        ]);

        $service->syncPhotos($customer, [$type => $this->{$property}], [], Auth::user());
        $this->reset($property);
        $this->dispatch('toast', type: 'success', message: "{$label} berhasil diunggah.");
    }

    public function deletePhoto(string $type, CustomerConnectionService $service): void
    {
        $meta = Customer::PHOTO_FIELDS[$type] ?? null;
        if ($meta === null) {
            return;
        }

        $customer = Customer::query()->findOrFail($this->customerId);
        Gate::authorize('update', $customer);

        $service->syncPhotos($customer, [], [$type], Auth::user());
        $this->dispatch('toast', type: 'success', message: "{$meta['label']} berhasil dihapus.");
    }

    public function render()
    {
        $customer = Customer::query()
            ->with([
                'area:id,name,code',
                'village:id,name,district',
                'odpPort:id,odp_id,port_number,status',
                'odpPort.odp:id,pon_id,odc_id,area_village_id,name,code,latitude,longitude,in_power_dbm,out_power_dbm,has_additional_splitter,additional_splitter_ratio',
                'odpPort.odp.odc:id,name,code,in_power_dbm,out_power_dbm',
                'odpPort.odp.pon:id,olt_id,pon_number,label,sfp_type,sfp_tx_power_dbm',
                'odpPort.odp.pon.olt:id,area_id,pop_id,name,code',
                'odpPort.odp.pon.olt.pop:id,name,code',
                'odpPort.odp.pon.olt.area:id,name,code',
                'opticalPowerHistories' => fn ($query) => $query->with('recordedBy:id,name')->limit(15),
            ])
            ->findOrFail($this->customerId);

        Gate::authorize('view', $customer);

        $histories = $customer->connectionHistories()
            ->with([
                'performedBy:id,name',
                'oldOdpPort:id,odp_id,port_number',
                'oldOdpPort.odp:id,name,code',
                'newOdpPort:id,odp_id,port_number',
                'newOdpPort.odp:id,name,code',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('livewire.customers.show', [
            'customer' => $customer,
            'histories' => $histories,
            'canManage' => Gate::allows('manageConnection', $customer),
            'photoFields' => Customer::PHOTO_FIELDS,
        ])->layout('components.layouts.app', [
            'title' => 'Detail Pelanggan',
            'pageTitle' => $customer->name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Pelanggan', 'url' => route('customers.index')],
                ['label' => $customer->name],
            ],
        ]);
    }
}
