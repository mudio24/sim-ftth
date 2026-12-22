<?php

namespace App\Livewire\Components;

use App\Models\Customer;
use App\Models\Odp;
use App\Models\Pon;
use App\Services\OpticalPowerService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class OpticalPowerModal extends Component
{
    #[Locked]
    public ?int $ponId = null;

    #[Locked]
    public ?int $odpId = null;

    public bool $open = false;

    public string $selectedOdpId = '';

    public string $selectedCustomerId = '';

    public string $odpOutDbm = '';

    public string $customerRxDbm = '';

    public string $notes = '';

    public ?string $errorMessage = null;

    public function mount(?int $ponId = null, ?int $odpId = null): void
    {
        if ($odpId !== null) {
            $odp = Odp::query()->findOrFail($odpId);
            $this->odpId = $odp->id;
            $this->ponId = $odp->pon_id;
            $this->selectedOdpId = (string) $odp->id;

            return;
        }

        if ($ponId !== null) {
            $pon = Pon::query()->findOrFail($ponId);
            $this->ponId = $pon->id;
        }
    }

    #[On('open-optical-power-modal')]
    public function openModal(?int $customerId = null, ?int $odpId = null): void
    {
        $this->authorizeContext();
        $this->resetValidation();
        $this->errorMessage = null;
        $this->notes = '';

        $targetOdpId = $this->odpId ?? $odpId;
        $targetCustomer = null;

        if ($customerId !== null) {
            $targetCustomer = Customer::query()
                ->with('odpPort.odp')
                ->find($customerId);

            if ($targetCustomer) {
                $customerOdp = $targetCustomer->odpPort?->odp;

                if ($this->odpId !== null && $customerOdp?->id !== $this->odpId) {
                    $targetCustomer = null;
                } elseif ($this->odpId === null && $this->ponId !== null && $customerOdp?->pon_id !== $this->ponId) {
                    $targetCustomer = null;
                } else {
                    $targetOdpId = $customerOdp?->id ?? $targetOdpId;
                }
            }
        }

        if ($this->odpId === null && $this->ponId !== null && $targetOdpId !== null) {
            $validOdp = Odp::query()
                ->where('id', $targetOdpId)
                ->where('pon_id', $this->ponId)
                ->exists();

            if (! $validOdp) {
                $targetOdpId = null;
            }
        }

        $this->selectedOdpId = $targetOdpId !== null ? (string) $targetOdpId : '';
        $this->selectedCustomerId = $targetCustomer !== null ? (string) $targetCustomer->id : '';

        $this->hydrateCurrentValues();
        $this->open = true;
    }

    public function closeModal(): void
    {
        $this->open = false;
        $this->errorMessage = null;
        $this->resetValidation();
    }

    public function updatedSelectedOdpId(): void
    {
        $this->selectedCustomerId = '';
        $this->hydrateCurrentValues();
    }

    public function updatedSelectedCustomerId(): void
    {
        if ($this->selectedCustomerId !== '') {
            $customer = Customer::query()->with('odpPort.odp')->find((int) $this->selectedCustomerId);
            if ($customer?->odpPort?->odp && $this->odpId === null) {
                $odp = $customer->odpPort->odp;
                if ($this->ponId === null || $odp->pon_id === $this->ponId) {
                    $this->selectedOdpId = (string) $odp->id;
                }
            }
        }

        $this->hydrateCurrentValues();
    }

    public function save(OpticalPowerService $opticalService): void
    {
        $this->authorizeContext();
        $this->errorMessage = null;

        $normalized = [
            'odpOutDbm' => $this->normalizeInput($this->odpOutDbm),
            'customerRxDbm' => $this->normalizeInput($this->customerRxDbm),
            'notes' => trim($this->notes) !== '' ? trim($this->notes) : null,
        ];

        $validated = Validator::make($normalized, [
            'odpOutDbm' => ['nullable', 'numeric', 'between:-60,20'],
            'customerRxDbm' => ['nullable', 'numeric', 'between:-60,10'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'odpOutDbm.numeric' => 'Nilai OUT ODP harus berupa angka.',
            'odpOutDbm.between' => 'Nilai OUT ODP harus antara -60 sampai 20 dBm.',
            'customerRxDbm.numeric' => 'Nilai RX Pelanggan harus berupa angka.',
            'customerRxDbm.between' => 'Nilai RX Pelanggan harus antara -60 sampai 10 dBm.',
        ])->validate();

        $hasAnyOpticalValue = $validated['odpOutDbm'] !== null
            || $validated['customerRxDbm'] !== null;

        if (! $hasAnyOpticalValue) {
            $this->errorMessage = 'Isi minimal satu nilai redaman (OUT ODP atau RX Pelanggan).';

            return;
        }

        $odp = null;
        $effectiveOdpId = $this->odpId ?? ($this->selectedOdpId !== '' ? (int) $this->selectedOdpId : null);
        if ($effectiveOdpId !== null) {
            $odp = Odp::query()->find($effectiveOdpId);
            if (! $odp || ($this->ponId !== null && $odp->pon_id !== $this->ponId)) {
                $this->errorMessage = 'ODP tidak valid untuk PON ini.';

                return;
            }
        }

        $customer = null;
        if ($this->selectedCustomerId !== '') {
            $customer = Customer::query()->with('odpPort.odp')->find((int) $this->selectedCustomerId);
            if (! $customer) {
                $this->errorMessage = 'Pelanggan tidak ditemukan.';

                return;
            }

            Gate::authorize('update', $customer);

            $customerOdp = $customer->odpPort?->odp;
            if ($this->odpId !== null && $customerOdp?->id !== $this->odpId) {
                $this->errorMessage = 'Pelanggan ini tidak terhubung pada ODP ini.';

                return;
            }

            if ($this->ponId !== null && $customerOdp?->pon_id !== $this->ponId) {
                $this->errorMessage = 'Pelanggan ini tidak terhubung pada PON ini.';

                return;
            }

            $odp = $odp ?? $customerOdp;
        }

        $opticalService->recordMeasurement([
            'pon_id' => $this->ponId ?? $odp?->pon_id,
            'odp_id' => $odp?->id,
            'odp_port_id' => $customer?->odp_port_id,
            'customer_id' => $customer?->id,
            'odp_out_dbm' => $validated['odpOutDbm'],
            'customer_rx_dbm' => $validated['customerRxDbm'],
            'notes' => $validated['notes'],
            'source' => 'manual',
        ], Auth::user());

        $this->open = false;
        $this->notes = '';
        $this->dispatch('optical-power-recorded');
        $this->dispatch('toast', type: 'success', message: $customer
            ? "Redaman optik untuk {$customer->name} berhasil diperbarui."
            : 'Redaman optik berhasil diperbarui.');
    }

    public function render()
    {
        $pon = $this->ponId !== null ? Pon::query()->find($this->ponId) : null;
        $lockedOdp = $this->odpId !== null ? Odp::query()->find($this->odpId) : null;

        $odpOptions = $this->odpId === null && $this->ponId !== null
            ? Odp::query()
                ->where('pon_id', $this->ponId)
                ->orderBy('name')
                ->get(['id', 'name', 'code'])
            : collect();

        $customerOptions = Customer::query()
            ->with('odpPort:id,odp_id,port_number')
            ->when($this->odpId !== null, function ($query): void {
                $query->whereHas('odpPort', fn ($pq) => $pq->where('odp_id', $this->odpId));
            })
            ->when($this->odpId === null && $this->selectedOdpId !== '', function ($query): void {
                $query->whereHas('odpPort', fn ($pq) => $pq->where('odp_id', (int) $this->selectedOdpId));
            })
            ->when($this->odpId === null && $this->selectedOdpId === '' && $this->ponId !== null, function ($query): void {
                $query->whereHas('odpPort.odp', fn ($oq) => $oq->where('pon_id', $this->ponId));
            })
            ->orderBy('name')
            ->get(['id', 'odp_port_id', 'name', 'rx_power_dbm']);

        $selectedOdp = $lockedOdp
            ?? ($this->selectedOdpId !== '' ? Odp::query()->find((int) $this->selectedOdpId) : null);

        return view('livewire.components.optical-power-modal', [
            'pon' => $pon,
            'lockedOdp' => $lockedOdp,
            'selectedOdp' => $selectedOdp,
            'odpOptions' => $odpOptions,
            'customerOptions' => $customerOptions,
        ]);
    }

    private function hydrateCurrentValues(): void
    {
        $effectiveOdpId = $this->odpId ?? ($this->selectedOdpId !== '' ? (int) $this->selectedOdpId : null);
        $odp = $effectiveOdpId !== null ? Odp::query()->find($effectiveOdpId) : null;
        $customer = $this->selectedCustomerId !== '' ? Customer::query()->find((int) $this->selectedCustomerId) : null;

        $this->odpOutDbm = $odp?->out_power_dbm !== null ? (string) $odp->out_power_dbm : '';
        $this->customerRxDbm = $customer?->rx_power_dbm !== null ? (string) $customer->rx_power_dbm : '';
    }

    private function authorizeContext(): void
    {
        if ($this->odpId !== null) {
            Gate::authorize('update', Odp::query()->findOrFail($this->odpId));

            return;
        }

        if ($this->ponId !== null) {
            Gate::authorize('update', Pon::query()->findOrFail($this->ponId));

            return;
        }

        abort(403);
    }

    private function normalizeInput(string $value): ?string
    {
        $trimmed = str_replace(',', '.', trim($value));

        return $trimmed !== '' ? $trimmed : null;
    }
}
