<?php

namespace App\Livewire\Odcs;

use App\Enums\OdpStatus;
use App\Models\Area;
use App\Models\AreaVillage;
use App\Models\Odc;
use App\Models\Olt;
use App\Models\Pon;
use App\Models\Pop;
use App\Services\NetworkInfrastructureService;
use App\Support\CoordinateParser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class OdcForm extends Component
{
    #[Locked]
    public ?int $odcId = null;

    public string $areaId = '';

    public string $popId = '';

    public string $oltId = '';

    public string $ponId = '';

    public string $areaVillageId = '';

    public string $name = '';

    public string $code = '';

    public string $splitterRatio = '';

    public int $portCapacity = 8;

    public string $inPowerDbm = '';

    public string $outPowerDbm = '';

    public string $address = '';

    public string $coordinates = '';

    public string $status = 'active';

    public string $description = '';

    public function mount(?Odc $odc = null): void
    {
        if ($odc && $odc->exists) {
            Gate::authorize('update', $odc);
            $odc->loadMissing('pon.olt');
            $this->odcId = $odc->id;
            $this->areaId = (string) ($odc->area_id ?? '');
            $this->popId = (string) ($odc->pon?->olt?->pop_id ?? '');
            $this->oltId = (string) ($odc->pon?->olt_id ?? '');
            $this->ponId = (string) $odc->pon_id;
            $this->areaVillageId = (string) ($odc->area_village_id ?? '');
            $this->name = $odc->name;
            $this->code = $odc->code;
            $this->splitterRatio = (string) ($odc->splitter_ratio ?? '');
            $this->portCapacity = (int) $odc->port_capacity;
            $this->inPowerDbm = $odc->in_power_dbm !== null ? (string) $odc->in_power_dbm : '';
            $this->outPowerDbm = $odc->out_power_dbm !== null ? (string) $odc->out_power_dbm : '';
            $this->address = (string) ($odc->address ?? '');
            $this->coordinates = CoordinateParser::format($odc->latitude, $odc->longitude);
            $this->status = $odc->status->value;
            $this->description = (string) ($odc->description ?? '');

            return;
        }

        Gate::authorize('create', Odc::class);

        $preselectedPon = request()->query('pon_id');
        if ($preselectedPon !== null) {
            $pon = Pon::query()->with('olt')->find($preselectedPon);
            if ($pon) {
                $this->ponId = (string) $pon->id;
                $this->oltId = (string) $pon->olt_id;
                $this->popId = (string) ($pon->olt?->pop_id ?? '');
                $this->areaId = (string) ($pon->olt?->area_id ?? '');
            }
        }
    }

    public function updatedAreaId(): void
    {
        $this->popId = '';
        $this->oltId = '';
        $this->ponId = '';
        $this->areaVillageId = '';
    }

    public function updatedPopId(): void
    {
        $this->oltId = '';
        $this->ponId = '';
    }

    public function updatedOltId(): void
    {
        $this->ponId = '';
    }

    public function save(NetworkInfrastructureService $service)
    {
        $existing = $this->odcId !== null ? Odc::query()->findOrFail($this->odcId) : null;
        if ($existing) {
            Gate::authorize('update', $existing);
        } else {
            Gate::authorize('create', Odc::class);
        }

        $this->name = trim($this->name);
        $this->code = mb_strtoupper(trim($this->code));
        $inPower = str_replace(',', '.', trim($this->inPowerDbm));
        $outPower = str_replace(',', '.', trim($this->outPowerDbm));
        $parsedCoordinates = CoordinateParser::parse($this->coordinates);

        $validated = Validator::make([
            'pon_id' => $this->ponId !== '' ? (int) $this->ponId : null,
            'area_village_id' => $this->areaVillageId !== '' ? (int) $this->areaVillageId : null,
            'name' => $this->name,
            'code' => $this->code,
            'splitter_ratio' => trim($this->splitterRatio) !== '' ? trim($this->splitterRatio) : null,
            'port_capacity' => $this->portCapacity,
            'in_power_dbm' => $inPower !== '' ? $inPower : null,
            'out_power_dbm' => $outPower !== '' ? $outPower : null,
            'address' => trim($this->address) !== '' ? trim($this->address) : null,
            'latitude' => $parsedCoordinates['latitude'],
            'longitude' => $parsedCoordinates['longitude'],
            'status' => $this->status,
            'description' => trim($this->description) !== '' ? trim($this->description) : null,
        ], [
            'pon_id' => ['required', 'integer', Rule::exists('pons', 'id')],
            'area_village_id' => ['nullable', 'integer', Rule::exists('area_villages', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:64', Rule::unique('odcs', 'code')->ignore($this->odcId)],
            'splitter_ratio' => ['nullable', 'string', 'max:32'],
            'port_capacity' => ['required', 'integer', 'min:1', 'max:128'],
            'in_power_dbm' => ['nullable', 'numeric', 'between:-60,20'],
            'out_power_dbm' => ['nullable', 'numeric', 'between:-60,20'],
            'address' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'status' => ['required', Rule::in(array_map(fn (OdpStatus $s) => $s->value, OdpStatus::cases()))],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'pon_id.required' => 'PON induk wajib dipilih.',
            'name.required' => 'Nama ODC wajib diisi.',
            'code.required' => 'Kode ODC wajib diisi.',
            'code.unique' => 'Kode ODC sudah digunakan.',
        ])->validate();

        $saved = $service->saveOdc($existing, $validated, Auth::user());

        session()->flash('status', $existing
            ? 'Data ODC berhasil diperbarui.'
            : 'ODC baru berhasil ditambahkan.');

        return redirect()->route('odcs.show', $saved);
    }

    public function render()
    {
        $editingOdc = $this->odcId !== null ? Odc::query()->findOrFail($this->odcId) : null;
        if ($editingOdc) {
            Gate::authorize('update', $editingOdc);
        } else {
            Gate::authorize('create', Odc::class);
        }

        $pageTitle = $editingOdc === null ? 'Tambah ODC' : 'Edit ODC';

        $areas = Area::query()->orderBy('name')->get(['id', 'name', 'code']);
        $pops = Pop::query()
            ->when($this->areaId !== '', fn ($q) => $q->where('area_id', (int) $this->areaId))
            ->orderBy('name')
            ->get(['id', 'area_id', 'name', 'code']);
        $olts = Olt::query()
            ->when($this->areaId !== '', fn ($q) => $q->where('area_id', (int) $this->areaId))
            ->when($this->popId !== '', fn ($q) => $q->where('pop_id', (int) $this->popId))
            ->orderBy('name')
            ->get(['id', 'area_id', 'pop_id', 'name', 'code']);
        $pons = Pon::query()
            ->with('olt:id,name')
            ->when($this->oltId !== '', fn ($q) => $q->where('olt_id', (int) $this->oltId))
            ->when($this->oltId === '' && $this->areaId !== '', fn ($q) => $q->whereHas('olt', fn ($oq) => $oq->where('area_id', (int) $this->areaId)))
            ->orderBy('pon_number')
            ->get(['id', 'olt_id', 'pon_number', 'label']);
        $villages = $this->areaId !== ''
            ? AreaVillage::query()->where('area_id', (int) $this->areaId)->orderBy('district')->orderBy('name')->get(['id', 'name', 'district'])
            : collect();

        return view('livewire.odcs.form', [
            'editing' => $editingOdc !== null,
            'areas' => $areas,
            'pops' => $pops,
            'olts' => $olts,
            'pons' => $pons,
            'villages' => $villages,
            'statuses' => OdpStatus::cases(),
        ])->layout('components.layouts.app', [
            'title' => $pageTitle,
            'pageTitle' => $pageTitle,
            'tabTitle' => $editingOdc ? 'Edit: '.$editingOdc->name : $pageTitle,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'ODC', 'url' => route('odcs.index')],
                ['label' => $pageTitle],
            ],
        ]);
    }
}
