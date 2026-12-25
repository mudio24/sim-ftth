<?php

namespace App\Livewire\Pons;

use App\Models\Olt;
use App\Models\Pon;
use App\Services\AppSettingsService;
use App\Services\NetworkInfrastructureService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PonForm extends Component
{
    #[Locked]
    public ?int $ponId = null;

    public string $oltId = '';

    public string $ponNumber = '';

    public string $label = '';

    public string $sfpType = '';

    public string $sfpTxPowerDbm = '';

    public string $description = '';

    public bool $isActive = true;

    public function mount(?Pon $pon = null): void
    {
        if ($pon && $pon->exists) {
            Gate::authorize('update', $pon);
            $this->ponId = $pon->id;
            $this->oltId = (string) $pon->olt_id;
            $this->ponNumber = (string) $pon->pon_number;
            $this->label = (string) ($pon->label ?? '');
            $this->sfpType = (string) ($pon->sfp_type ?? '');
            $this->sfpTxPowerDbm = $pon->sfp_tx_power_dbm !== null ? (string) $pon->sfp_tx_power_dbm : '';
            $this->description = (string) ($pon->description ?? '');
            $this->isActive = $pon->is_active;

            return;
        }

        Gate::authorize('create', Pon::class);

        $this->sfpType = app(AppSettingsService::class)->defaultSfpType();

        $preselectedOlt = request()->query('olt_id');
        if ($preselectedOlt !== null && Olt::query()->whereKey($preselectedOlt)->exists()) {
            $this->oltId = (string) $preselectedOlt;
        }
    }

    public function save(NetworkInfrastructureService $service)
    {
        $existing = $this->ponId !== null ? Pon::query()->findOrFail($this->ponId) : null;
        if ($existing) {
            Gate::authorize('update', $existing);
        } else {
            Gate::authorize('create', Pon::class);
        }

        $oltId = $this->oltId !== '' ? (int) $this->oltId : null;
        $ponNumber = trim($this->ponNumber);
        $label = trim($this->label);
        $sfpType = trim($this->sfpType);
        $sfpTx = str_replace(',', '.', trim($this->sfpTxPowerDbm));
        $description = trim($this->description);

        $validated = Validator::make([
            'olt_id' => $oltId,
            'pon_number' => $ponNumber !== '' ? $ponNumber : null,
            'label' => $label !== '' ? $label : null,
            'sfp_type' => $sfpType !== '' ? $sfpType : null,
            'sfp_tx_power_dbm' => $sfpTx !== '' ? $sfpTx : null,
            'description' => $description !== '' ? $description : null,
            'is_active' => $this->isActive,
        ], [
            'olt_id' => ['required', 'integer', Rule::exists('olts', 'id')],
            'pon_number' => [
                'required',
                'integer',
                'min:1',
                'max:65535',
                Rule::unique('pons', 'pon_number')
                    ->where(fn ($query) => $query->where('olt_id', $oltId))
                    ->ignore($this->ponId),
            ],
            'label' => ['nullable', 'string', 'max:255'],
            'sfp_type' => ['nullable', 'string', 'max:64'],
            'sfp_tx_power_dbm' => ['nullable', 'numeric', 'between:-30,30'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ], [
            'olt_id.required' => 'OLT induk wajib dipilih.',
            'olt_id.exists' => 'OLT yang dipilih tidak valid.',
            'pon_number.required' => 'Nomor PON wajib diisi.',
            'pon_number.integer' => 'Nomor PON harus berupa bilangan bulat.',
            'pon_number.min' => 'Nomor PON minimal 1.',
            'pon_number.unique' => 'Nomor PON sudah terdaftar pada OLT yang dipilih.',
            'sfp_tx_power_dbm.numeric' => 'Output SFP (dBm) harus berupa angka.',
            'sfp_tx_power_dbm.between' => 'Output SFP (dBm) harus antara -30 sampai 30 dBm.',
        ])->validate();

        $validated['pon_number'] = (int) $validated['pon_number'];

        $saved = $service->savePon($existing, $validated, Auth::user());

        session()->flash('status', $existing
            ? 'Data PON berhasil diperbarui.'
            : 'PON baru berhasil ditambahkan.');

        return redirect()->route('pons.show', $saved);
    }

    public function render()
    {
        $editingPon = $this->ponId !== null ? Pon::query()->findOrFail($this->ponId) : null;
        if ($editingPon) {
            Gate::authorize('update', $editingPon);
        } else {
            Gate::authorize('create', Pon::class);
        }

        $pageTitle = $editingPon === null ? 'Tambah PON' : 'Edit PON';
        $tabTitle = $editingPon
            ? 'Edit: PON '.$editingPon->pon_number.($editingPon->label ? ' ('.$editingPon->label.')' : '')
            : $pageTitle;

        return view('livewire.pons.form', [
            'editing' => $editingPon !== null,
            'olts' => Olt::query()->with('area:id,name')->orderBy('name')->get(['id', 'area_id', 'name', 'code', 'is_active']),
        ])->layout('components.layouts.app', [
            'title' => $pageTitle,
            'pageTitle' => $pageTitle,
            'tabTitle' => $tabTitle,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'PON', 'url' => route('pons.index')],
                ['label' => $pageTitle],
            ],
        ]);
    }
}
