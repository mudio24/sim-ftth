<?php

namespace App\Livewire\Olts;

use App\Models\Area;
use App\Models\Olt;
use App\Models\Pop;
use App\Services\NetworkInfrastructureService;
use App\Support\CoordinateParser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class OltForm extends Component
{
    #[Locked]
    public ?int $oltId = null;

    public string $areaId = '';

    public string $popId = '';

    public string $name = '';

    public string $code = '';

    public string $brand = '';

    public string $model = '';

    public string $ipAddress = '';

    public string $address = '';

    public string $coordinates = '';

    public string $description = '';

    public bool $isActive = true;

    public function mount(?Olt $olt = null): void
    {
        if ($olt && $olt->exists) {
            Gate::authorize('update', $olt);
            $this->oltId = $olt->id;
            $this->areaId = (string) $olt->area_id;
            $this->popId = (string) ($olt->pop_id ?? '');
            $this->name = $olt->name;
            $this->code = $olt->code;
            $this->brand = (string) ($olt->brand ?? '');
            $this->model = (string) ($olt->model ?? '');
            $this->ipAddress = (string) ($olt->ip_address ?? '');
            $this->address = (string) ($olt->address ?? '');
            $this->coordinates = CoordinateParser::format($olt->latitude, $olt->longitude);
            $this->description = (string) ($olt->description ?? '');
            $this->isActive = $olt->is_active;

            return;
        }

        Gate::authorize('create', Olt::class);

        $preselectedArea = request()->query('area_id');
        if ($preselectedArea !== null && Area::query()->whereKey($preselectedArea)->exists()) {
            $this->areaId = (string) $preselectedArea;
        }

        $preselectedPop = request()->query('pop_id');
        if ($preselectedPop !== null) {
            $pop = Pop::query()->find($preselectedPop);
            if ($pop) {
                $this->popId = (string) $pop->id;
                $this->areaId = (string) $pop->area_id;
            }
        }
    }

    public function updatedAreaId(): void
    {
        $this->popId = '';
    }

    public function save(NetworkInfrastructureService $service)
    {
        $existing = $this->oltId !== null ? Olt::query()->findOrFail($this->oltId) : null;
        if ($existing) {
            Gate::authorize('update', $existing);
        } else {
            Gate::authorize('create', Olt::class);
        }

        $this->name = trim($this->name);
        $this->code = mb_strtoupper(trim($this->code));
        $brand = trim($this->brand);
        $model = trim($this->model);
        $ipAddress = trim($this->ipAddress);
        $address = trim($this->address);
        $description = trim($this->description);
        $parsedCoordinates = CoordinateParser::parse($this->coordinates);

        $validated = Validator::make([
            'area_id' => $this->areaId !== '' ? (int) $this->areaId : null,
            'pop_id' => $this->popId !== '' ? (int) $this->popId : null,
            'name' => $this->name,
            'code' => $this->code,
            'brand' => $brand !== '' ? $brand : null,
            'model' => $model !== '' ? $model : null,
            'ip_address' => $ipAddress !== '' ? $ipAddress : null,
            'address' => $address !== '' ? $address : null,
            'latitude' => $parsedCoordinates['latitude'],
            'longitude' => $parsedCoordinates['longitude'],
            'description' => $description !== '' ? $description : null,
            'is_active' => $this->isActive,
        ], [
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')],
            'pop_id' => ['nullable', 'integer', Rule::exists('pops', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:64',
                Rule::unique('olts', 'code')->ignore($this->oltId),
            ],
            'brand' => ['nullable', 'string', 'max:255'],
            'model' => ['nullable', 'string', 'max:255'],
            'ip_address' => ['nullable', 'ip', 'max:45'],
            'address' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ], [
            'area_id.required' => 'Wilayah wajib dipilih.',
            'area_id.exists' => 'Wilayah yang dipilih tidak valid.',
            'name.required' => 'Nama OLT wajib diisi.',
            'code.required' => 'Kode OLT wajib diisi.',
            'code.unique' => 'Kode OLT sudah digunakan.',
            'ip_address.ip' => 'Format IP address tidak valid.',
        ])->validate();

        $saved = $service->saveOlt($existing, $validated, Auth::user());

        session()->flash('status', $existing
            ? 'Data OLT berhasil diperbarui.'
            : 'OLT baru berhasil ditambahkan.');

        return redirect()->route('olts.show', $saved);
    }

    public function render()
    {
        $editingOlt = $this->oltId !== null ? Olt::query()->findOrFail($this->oltId) : null;
        if ($editingOlt) {
            Gate::authorize('update', $editingOlt);
        } else {
            Gate::authorize('create', Olt::class);
        }

        $pageTitle = $editingOlt === null ? 'Tambah OLT' : 'Edit OLT';

        return view('livewire.olts.form', [
            'editing' => $editingOlt !== null,
            'areas' => Area::query()->orderBy('name')->get(['id', 'name', 'code', 'is_active']),
            'pops' => Pop::query()
                ->when($this->areaId !== '', fn ($q) => $q->where('area_id', (int) $this->areaId))
                ->orderBy('name')
                ->get(['id', 'area_id', 'name', 'code']),
        ])->layout('components.layouts.app', [
            'title' => $pageTitle,
            'pageTitle' => $pageTitle,
            'tabTitle' => $editingOlt ? 'Edit: '.$editingOlt->name : $pageTitle,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'OLT', 'url' => route('olts.index')],
                ['label' => $pageTitle],
            ],
        ]);
    }
}
