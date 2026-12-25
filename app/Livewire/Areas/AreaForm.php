<?php

namespace App\Livewire\Areas;

use App\Models\Area;
use App\Services\NetworkInfrastructureService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class AreaForm extends Component
{
    #[Locked]
    public ?int $areaId = null;

    public string $name = '';

    public string $code = '';

    public string $description = '';

    public bool $isActive = true;

    public function mount(?Area $area = null): void
    {
        if ($area && $area->exists) {
            Gate::authorize('update', $area);
            $this->areaId = $area->id;
            $this->name = $area->name;
            $this->code = $area->code;
            $this->description = (string) ($area->description ?? '');
            $this->isActive = $area->is_active;

            return;
        }

        Gate::authorize('create', Area::class);
    }

    public function save(NetworkInfrastructureService $service)
    {
        $existing = $this->areaId !== null ? Area::query()->findOrFail($this->areaId) : null;
        if ($existing) {
            Gate::authorize('update', $existing);
        } else {
            Gate::authorize('create', Area::class);
        }

        $this->name = trim($this->name);
        $this->code = mb_strtoupper(trim($this->code));
        $description = trim($this->description);

        $validated = Validator::make([
            'name' => $this->name,
            'code' => $this->code,
            'description' => $description !== '' ? $description : null,
            'is_active' => $this->isActive,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'code' => [
                'required',
                'string',
                'max:32',
                Rule::unique('areas', 'code')->ignore($this->areaId),
            ],
            'description' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama wilayah wajib diisi.',
            'code.required' => 'Kode wilayah wajib diisi.',
            'code.unique' => 'Kode wilayah sudah digunakan.',
            'code.max' => 'Kode wilayah maksimal 32 karakter.',
        ])->validate();

        $saved = $service->saveArea($existing, $validated, Auth::user());

        session()->flash('status', $existing
            ? 'Data wilayah berhasil diperbarui.'
            : 'Wilayah baru berhasil ditambahkan.');

        return redirect()->route('areas.show', $saved);
    }

    public function render()
    {
        $editingArea = $this->areaId !== null ? Area::query()->findOrFail($this->areaId) : null;
        if ($editingArea) {
            Gate::authorize('update', $editingArea);
        } else {
            Gate::authorize('create', Area::class);
        }

        $pageTitle = $editingArea === null ? 'Tambah wilayah' : 'Edit wilayah';

        return view('livewire.areas.form', [
            'editing' => $editingArea !== null,
        ])->layout('components.layouts.app', [
            'title' => $editingArea === null ? 'Tambah Wilayah' : 'Edit Wilayah',
            'pageTitle' => $pageTitle,
            'tabTitle' => $editingArea ? 'Edit: '.$editingArea->name : $pageTitle,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Wilayah', 'url' => route('areas.index')],
                ['label' => $pageTitle],
            ],
        ]);
    }
}
