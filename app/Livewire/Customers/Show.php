<?php

namespace App\Livewire\Customers;

use App\Enums\CustomerStatus;
use App\Models\Customer;
use App\Services\CustomerConnectionService;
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
    public int $customerId;

    public bool $showDisconnectModal = false;

    public string $disconnectStatus = 'inactive';

    public string $disconnectReason = '';

    public string $disconnectNotes = '';

    public ?string $errorMessage = null;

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

    public function render()
    {
        $customer = Customer::query()
            ->with([
                'area:id,name,code',
                'odpPort:id,odp_id,port_number,status',
                'odpPort.odp:id,pon_id,name,code,latitude,longitude',
                'odpPort.odp.pon:id,olt_id,pon_number,label',
                'odpPort.odp.pon.olt:id,area_id,name,code',
                'odpPort.odp.pon.olt.area:id,name,code',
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
