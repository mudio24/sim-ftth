<?php

namespace App\Livewire\Pops;

use App\Models\Area;
use App\Models\Pop;
use App\Services\NetworkInfrastructureService;
use App\Support\CoordinateParser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class PopForm extends Component
{
    #[Locked]
    public ?int $popId = null;

    public string $areaId = '';

    public string $name = '';

    public string $code = '';

    public string $address = '';

    public string $coordinates = '';

    public string $description = '';

    public bool $isActive = true;

    public function mount(?Pop $pop = null): void
    {
        if ($pop && $pop->exists) {
            Gate::authorize('update', $pop);
            $this->popId = $pop->id;
            $this->areaId = (string) $pop->area_id;
            $this->name = $pop->name;
            $this->code = $pop->code;
            $this->address = (string) ($pop->address ?? '');
            $this->coordinates = CoordinateParser::format($pop->latitude, $pop->longitude);
            $this->description = (string) ($pop->description ?? '');
            $this->isActive = $pop->is_active;

            return;
        }

        Gate::authorize('create', Pop::class);

        $preselectedArea = request()->query('area_id');
        if ($preselectedArea !== null && Area::query()->whereKey($preselectedArea)->exists()) {
            $this->areaId = (string) $preselectedArea;
        }
    }

    public function save(NetworkInfrastructureService $service)
    {
        $existing = $this->popId !== null ? Pop::query()->findOrFail($this->popId) : null;
        if ($existing) {
            Gate::authorize('update', $existing);
        } else {
            Gate::authorize('create', Pop::class);
        }

        $this->name = trim($this->name);
        $this->code = mb_strtoupper(trim($this->code));
        $address = trim($this->address);
        $description = trim($this->description);
        $parsedCoordinates = CoordinateParser::parse($this->coordinates);

        $validated = Validator::make([
            'area_id' => $this->areaId !== '' ? (int) $this->areaId : null,
            'name' => $this->name,
            'code' => $this->code,
            'address' => $address !== '' ? $address : null,
            'latitude' => $parsedCoordinates['latitude'],
            'longitude' => $parsedCoordinates['longitude'],
            'description' => $description !== '' ? $description : null,
            'is_active' => $this->isActive,
        ], [
            'area_id' => ['required', 'integer', Rule::exists('areas', 'id')],
            'name' => ['required', 'string', 'max:255'],
            'code' => ['required', 'string', 'max:64', Rule::unique('pops', 'code')->ignore($this->popId)],
            'address' => ['nullable', 'string', 'max:2000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ], [
            'area_id.required' => 'Wilayah wajib dipilih.',
            'name.required' => 'Nama POP wajib diisi.',
            'code.required' => 'Kode POP wajib diisi.',
            'code.unique' => 'Kode POP sudah digunakan.',
        ])->validate();

        $saved = $service->savePop($existing, $validated, Auth::user());

        session()->flash('status', $existing
            ? 'Data POP berhasil diperbarui.'
            : 'POP baru berhasil ditambahkan.');

        return redirect()->route('pops.show', $saved);
    }

    public function render()
    {
        $editingPop = $this->popId !== null ? Pop::query()->findOrFail($this->popId) : null;
        if ($editingPop) {
            Gate::authorize('update', $editingPop);
        } else {
            Gate::authorize('create', Pop::class);
        }

        $pageTitle = $editingPop === null ? 'Tambah POP' : 'Edit POP';

        return view('livewire.pops.form', [
            'editing' => $editingPop !== null,
            'areas' => Area::query()->orderBy('name')->get(['id', 'name', 'code']),
        ])->layout('components.layouts.app', [
            'title' => $pageTitle,
            'pageTitle' => $pageTitle,
            'tabTitle' => $editingPop ? 'Edit: '.$editingPop->name : $pageTitle,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'POP', 'url' => route('pops.index')],
                ['label' => $pageTitle],
            ],
        ]);
    }
}
