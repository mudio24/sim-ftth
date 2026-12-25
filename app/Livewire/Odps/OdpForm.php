<?php

namespace App\Livewire\Odps;

use App\Enums\OdpStatus;
use App\Models\AreaVillage;
use App\Models\Odc;
use App\Models\Odp;
use App\Models\Pon;
use App\Services\AppSettingsService;
use App\Services\OdpService;
use App\Support\CoordinateParser;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class OdpForm extends Component
{
    #[Locked]
    public ?int $odpId = null;

    public string $ponId = '';

    public string $odcId = '';

    public string $areaVillageId = '';

    public string $name = '';

    public string $code = '';

    public string $address = '';

    public string $locationHint = '';

    public bool $useGps = false;

    public string $coordinates = '';

    public int $portCapacity = 8;

    public string $status = 'active';

    public string $inPowerDbm = '';

    public string $outPowerDbm = '';

    public bool $hasAdditionalSplitter = false;

    public string $additionalSplitterRatio = '';

    public string $additionalSplitterNotes = '';

    public string $description = '';

    public ?string $capacityError = null;

    public function mount(?Odp $odp = null): void
    {
        if ($odp && $odp->exists) {
            Gate::authorize('update', $odp);
            $this->odpId = $odp->id;
            $this->ponId = (string) $odp->pon_id;
            $this->odcId = (string) ($odp->odc_id ?? '');
            $this->areaVillageId = (string) ($odp->area_village_id ?? '');
            $this->name = $odp->name;
            $this->code = $odp->code;
            $this->address = (string) ($odp->address ?? '');
            $this->locationHint = (string) ($odp->location_hint ?? '');
            $this->coordinates = CoordinateParser::format($odp->latitude, $odp->longitude);
            $this->useGps = $this->coordinates !== '';
            $this->portCapacity = $odp->ports()->count();
            $this->status = $odp->status->value;
            $this->inPowerDbm = $odp->in_power_dbm !== null ? (string) $odp->in_power_dbm : '';
            $this->outPowerDbm = $odp->out_power_dbm !== null ? (string) $odp->out_power_dbm : '';
            $this->hasAdditionalSplitter = (bool) $odp->has_additional_splitter;
            $this->additionalSplitterRatio = (string) ($odp->additional_splitter_ratio ?? '');
            $this->additionalSplitterNotes = (string) ($odp->additional_splitter_notes ?? '');
            $this->description = (string) ($odp->description ?? '');

            return;
        }

        Gate::authorize('create', Odp::class);

        $settings = app(AppSettingsService::class);
        $this->portCapacity = $settings->defaultOdpPortCapacity();
        $this->additionalSplitterRatio = $settings->defaultSplitterRatio();

        $preselectedPon = request()->query('pon_id');
        if ($preselectedPon !== null && Pon::query()->whereKey($preselectedPon)->exists()) {
            $this->ponId = (string) $preselectedPon;
        }

        $preselectedOdc = request()->query('odc_id');
        if ($preselectedOdc !== null) {
            $odc = Odc::query()->find($preselectedOdc);
            if ($odc) {
                $this->odcId = (string) $odc->id;
                $this->ponId = (string) $odc->pon_id;
            }
        }
    }

    public function updatedPonId(): void
    {
        $this->odcId = '';
    }

    public function updatedUseGps(bool $value): void
    {
        if (! $value) {
            $this->coordinates = '';
        }
    }

    public function save(OdpService $service)
    {
        $existing = $this->odpId !== null ? Odp::query()->findOrFail($this->odpId) : null;
        if ($existing) {
            Gate::authorize('update', $existing);
        } else {
            Gate::authorize('create', Odp::class);
        }

        $this->capacityError = null;
        $this->name = trim($this->name);
        $this->code = mb_strtoupper(trim($this->code));
        $address = trim($this->address);
        $locationHint = trim($this->locationHint);
        $inPower = str_replace(',', '.', trim($this->inPowerDbm));
        $outPower = str_replace(',', '.', trim($this->outPowerDbm));
        $splitterRatio = $this->hasAdditionalSplitter ? trim($this->additionalSplitterRatio) : '';
        $splitterNotes = $this->hasAdditionalSplitter ? trim($this->additionalSplitterNotes) : '';
        $description = trim($this->description);

        $parsedCoordinates = CoordinateParser::parse(
            $this->coordinates,
            $this->useGps,
            'Koordinat GPS wajib diisi saat lokasi GPS diaktifkan.'
        );

        $validated = Validator::make([
            'pon_id' => $this->ponId !== '' ? (int) $this->ponId : null,
            'odc_id' => $this->odcId !== '' ? (int) $this->odcId : null,
            'area_village_id' => $this->areaVillageId !== '' ? (int) $this->areaVillageId : null,
            'name' => $this->name,
            'code' => $this->code,
            'address' => $address !== '' ? $address : null,
            'location_hint' => $locationHint !== '' ? $locationHint : null,
            'latitude' => $parsedCoordinates['latitude'],
            'longitude' => $parsedCoordinates['longitude'],
            'port_capacity' => $this->portCapacity,
            'status' => $this->status,
            'in_power_dbm' => $inPower !== '' ? $inPower : null,
            'out_power_dbm' => $outPower !== '' ? $outPower : null,
            'has_additional_splitter' => $this->hasAdditionalSplitter,
            'additional_splitter_ratio' => $splitterRatio !== '' ? $splitterRatio : null,
            'additional_splitter_notes' => $splitterNotes !== '' ? $splitterNotes : null,
            'description' => $description !== '' ? $description : null,
        ], [
            'pon_id' => ['required', 'integer', Rule::exists('pons', 'id')],
            'odc_id' => ['nullable', 'integer', Rule::exists('odcs', 'id')],
            'area_village_id' => ['nullable', 'integer', Rule::exists('area_villages', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('odps', 'code')->ignore($this->odpId),
            ],
            'address' => ['nullable', 'string', 'max:2000'],
            'location_hint' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'port_capacity' => ['required', 'integer', 'min:0', 'max:128'],
            'status' => ['required', Rule::in(array_map(fn (OdpStatus $s) => $s->value, OdpStatus::cases()))],
            'in_power_dbm' => ['nullable', 'numeric', 'between:-60,20'],
            'out_power_dbm' => ['nullable', 'numeric', 'between:-60,20'],
            'has_additional_splitter' => ['required', 'boolean'],
            'additional_splitter_ratio' => ['nullable', 'string', 'max:32'],
            'additional_splitter_notes' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
        ], [
            'pon_id.required' => 'PON induk wajib dipilih.',
            'pon_id.exists' => 'PON induk tidak valid.',
            'name.required' => 'Nama ODP wajib diisi.',
            'code.required' => 'Kode ODP wajib diisi.',
            'code.unique' => 'Kode ODP sudah digunakan.',
            'port_capacity.min' => 'Kapasitas port minimal 0.',
            'port_capacity.max' => 'Kapasitas port maksimal 128.',
        ])->validate();

        try {
            $saved = $service->saveOdp(
                $existing,
                $validated,
                (int) $validated['port_capacity'],
                Auth::user()
            );
        } catch (DomainException $exception) {
            $this->capacityError = $exception->getMessage();

            return null;
        }

        session()->flash('status', $existing
            ? 'Data ODP berhasil diperbarui.'
            : 'ODP baru dan port berhasil dibuat.');

        return redirect()->route('odps.show', $saved);
    }

    public function render()
    {
        $editingOdp = $this->odpId !== null ? Odp::query()->findOrFail($this->odpId) : null;
        if ($editingOdp) {
            Gate::authorize('update', $editingOdp);
        } else {
            Gate::authorize('create', Odp::class);
        }

        $pageTitle = $editingOdp === null ? 'Tambah ODP' : 'Edit ODP';

        $selectedPon = $this->ponId !== '' ? Pon::query()->with('olt:id,area_id')->find((int) $this->ponId) : null;
        $odcs = $this->ponId !== ''
            ? Odc::query()->where('pon_id', (int) $this->ponId)->orderBy('name')->get(['id', 'name', 'code'])
            : collect();
        $villages = $selectedPon?->olt?->area_id
            ? AreaVillage::query()->where('area_id', $selectedPon->olt->area_id)->orderBy('district')->orderBy('name')->get(['id', 'name', 'district'])
            : collect();

        return view('livewire.odps.form', [
            'editing' => $editingOdp !== null,
            'pons' => Pon::query()
                ->with(['olt:id,area_id,name,code', 'olt.area:id,name'])
                ->orderBy('olt_id')
                ->orderBy('pon_number')
                ->get(['id', 'olt_id', 'pon_number', 'label']),
            'odcs' => $odcs,
            'villages' => $villages,
            'statuses' => OdpStatus::cases(),
        ])->layout('components.layouts.app', [
            'title' => $pageTitle,
            'pageTitle' => $pageTitle,
            'tabTitle' => $editingOdp ? 'Edit: '.$editingOdp->name : $pageTitle,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'ODP', 'url' => route('odps.index')],
                ['label' => $pageTitle],
            ],
        ]);
    }
}
