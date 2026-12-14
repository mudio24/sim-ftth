<?php

namespace App\Livewire\Olts;

use App\Models\Area;
use App\Models\Olt;
use App\Services\NetworkInfrastructureService;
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

    public string $name = '';

    public string $code = '';

    public string $brand = '';

    public string $model = '';

    public string $ipAddress = '';

    public string $address = '';

    public string $latitude = '';

    public string $longitude = '';

    public string $description = '';

    public bool $isActive = true;

    public function mount(?Olt $olt = null): void
    {
        if ($olt && $olt->exists) {
            Gate::authorize('update', $olt);
            $this->oltId = $olt->id;
            $this->areaId = (string) $olt->area_id;
            $this->name = $olt->name;
            $this->code = $olt->code;
            $this->brand = (string) ($olt->brand ?? '');
            $this->model = (string) ($olt->model ?? '');
            $this->ipAddress = (string) ($olt->ip_address ?? '');
            $this->address = (string) ($olt->address ?? '');
            $this->latitude = $olt->latitude !== null ? (string) $olt->latitude : '';
            $this->longitude = $olt->longitude !== null ? (string) $olt->longitude : '';
            $this->description = (string) ($olt->description ?? '');
            $this->isActive = $olt->is_active;

            return;
        }

        Gate::authorize('create', Olt::class);

        $preselectedArea = request()->query('area_id');
        if ($preselectedArea !== null && Area::query()->whereKey($preselectedArea)->exists()) {
            $this->areaId = (string) $preselectedArea;
        }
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
        $latitude = trim($this->latitude);
        $longitude = trim($this->longitude);
        $description = trim($this->description);

        $validated = Validator::make([
            'area_id' => $this->areaId !== '' ? (int) $this->areaId : null,
            'name' => $this->name,
            'code' => $this->code,
            'brand' => $brand !== '' ? $brand : null,
            'model' => $model !== '' ? $model : null,
            'ip_address' => $ipAddress !== '' ? $ipAddress : null,
            'address' => $address !== '' ? $address : null,
            'latitude' => $latitude !== '' ? $latitude : null,
            'longitude' => $longitude !== '' ? $longitude : null,
            'description' => $description !== '' ? $description : null,
            'is_active' => $this->isActive,
        ], [
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')],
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
            'latitude.numeric' => 'Latitude harus berupa angka.',
            'latitude.between' => 'Latitude harus berada di antara -90 sampai 90.',
            'longitude.numeric' => 'Longitude harus berupa angka.',
            'longitude.between' => 'Longitude harus berada di antara -180 sampai 180.',
        ])->validate();

        $saved = $service->saveOlt($existing, $validated, Auth::user());

        session()->flash('status', $existing
            ? 'Data OLT berhasil diperbarui.'
            : 'OLT baru berhasil ditambahkan.');

        return redirect()->route('olts.show', $saved);
    }

    public function render()
    {
        if ($this->oltId !== null) {
            Gate::authorize('update', Olt::query()->findOrFail($this->oltId));
        } else {
            Gate::authorize('create', Olt::class);
        }

        $pageTitle = $this->oltId === null ? 'Tambah OLT' : 'Edit OLT';

        return view('livewire.olts.form', [
            'editing' => $this->oltId !== null,
            'areas' => Area::query()->orderBy('name')->get(['id', 'name', 'code', 'is_active']),
        ])->layout('components.layouts.app', [
            'title' => $pageTitle,
            'pageTitle' => $pageTitle,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'OLT', 'url' => route('olts.index')],
                ['label' => $pageTitle],
            ],
        ]);
    }
}
