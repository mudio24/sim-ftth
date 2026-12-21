<?php

namespace App\Livewire\Areas;

use App\Livewire\Concerns\HasNetworkDeleteModal;
use App\Models\Area;
use App\Models\AreaVillage;
use App\Services\NetworkDeletionService;
use App\Services\NetworkInfrastructureService;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Livewire\Attributes\Locked;
use Livewire\Component;
use Livewire\WithPagination;

class Show extends Component
{
    use HasNetworkDeleteModal, WithPagination;

    #[Locked]
    public int $areaId;

    public bool $confirmingDelete = false;

    public ?string $errorMessage = null;

    // Village management state
    public string $villageSearch = '';

    public string $villageName = '';

    public string $villageDistrict = '';

    public string $villageRegency = 'Subang';

    public string $villagePostalCode = '';

    public bool $villageIsCovered = true;

    public string $bulkVillages = '';

    public ?string $villageError = null;

    public function mount(Area $area): void
    {
        Gate::authorize('view', $area);
        $this->areaId = $area->id;
    }

    public function toggleStatus(NetworkInfrastructureService $service): void
    {
        $area = Area::query()->findOrFail($this->areaId);
        Gate::authorize('update', $area);

        $updated = $service->toggleAreaStatus($area, Auth::user());
        $this->errorMessage = null;

        $this->dispatch('toast', type: 'success', message: $updated->is_active
            ? "Wilayah {$updated->name} diaktifkan."
            : "Wilayah {$updated->name} dinonaktifkan.");
    }

    public function addVillage(NetworkInfrastructureService $service): void
    {
        $area = Area::query()->findOrFail($this->areaId);
        Gate::authorize('update', $area);
        $this->villageError = null;

        $name = trim($this->villageName);
        $district = trim($this->villageDistrict);
        $regency = trim($this->villageRegency);
        $postal = trim($this->villagePostalCode);

        $validated = Validator::make([
            'name' => $name,
            'district' => $district !== '' ? $district : null,
            'regency' => $regency !== '' ? $regency : null,
            'postal_code' => $postal !== '' ? $postal : null,
            'is_covered' => $this->villageIsCovered,
        ], [
            'name' => ['required', 'string', 'max:120'],
            'district' => ['nullable', 'string', 'max:120'],
            'regency' => ['nullable', 'string', 'max:120'],
            'postal_code' => ['nullable', 'string', 'max:10'],
            'is_covered' => ['required', 'boolean'],
        ], [
            'name.required' => 'Nama desa wajib diisi.',
        ])->validate();

        $duplicate = AreaVillage::query()
            ->where('area_id', $area->id)
            ->where('name', $validated['name'])
            ->where('district', $validated['district'])
            ->exists();

        if ($duplicate) {
            $this->villageError = "Desa {$validated['name']} sudah terdaftar pada wilayah ini.";

            return;
        }

        $service->saveVillage(null, [
            'area_id' => $area->id,
            ...$validated,
            'notes' => null,
        ], Auth::user());

        $this->reset(['villageName', 'villagePostalCode']);
        $this->dispatch('toast', type: 'success', message: "Desa {$validated['name']} berhasil ditambahkan.");
    }

    public function addBulkVillages(NetworkInfrastructureService $service): void
    {
        $area = Area::query()->findOrFail($this->areaId);
        Gate::authorize('update', $area);
        $this->villageError = null;

        $lines = preg_split('/\r\n|\r|\n/', trim($this->bulkVillages)) ?: [];
        $added = 0;

        foreach ($lines as $line) {
            $cleanLine = trim($line);
            if ($cleanLine === '') {
                continue;
            }

            $parts = array_map('trim', explode(',', $cleanLine));
            $name = $parts[0] ?? '';
            $district = ($parts[1] ?? '') !== '' ? $parts[1] : (trim($this->villageDistrict) ?: null);
            $regency = ($parts[2] ?? '') !== '' ? $parts[2] : (trim($this->villageRegency) ?: 'Subang');

            if ($name === '') {
                continue;
            }

            $exists = AreaVillage::query()
                ->where('area_id', $area->id)
                ->where('name', $name)
                ->where('district', $district)
                ->exists();

            if (! $exists) {
                $service->saveVillage(null, [
                    'area_id' => $area->id,
                    'name' => $name,
                    'district' => $district,
                    'regency' => $regency,
                    'postal_code' => null,
                    'is_covered' => true,
                    'notes' => null,
                ], Auth::user());
                $added++;
            }
        }

        $this->bulkVillages = '';
        $this->dispatch('toast', type: 'success', message: "{$added} desa baru ditambahkan.");
    }

    public function toggleVillageCoverage(int $villageId, NetworkInfrastructureService $service): void
    {
        $area = Area::query()->findOrFail($this->areaId);
        Gate::authorize('update', $area);

        $village = AreaVillage::query()->where('area_id', $area->id)->findOrFail($villageId);
        $service->saveVillage($village, [
            'area_id' => $area->id,
            'name' => $village->name,
            'district' => $village->district,
            'regency' => $village->regency,
            'postal_code' => $village->postal_code,
            'is_covered' => ! $village->is_covered,
            'notes' => $village->notes,
        ], Auth::user());

        $this->dispatch('toast', type: 'success', message: "Status cakupan desa {$village->name} diperbarui.");
    }

    public function deleteVillage(int $villageId, NetworkInfrastructureService $service): void
    {
        $area = Area::query()->findOrFail($this->areaId);
        Gate::authorize('update', $area);

        $village = AreaVillage::query()->where('area_id', $area->id)->findOrFail($villageId);
        $name = $village->name;
        $service->deleteVillage($village, Auth::user());

        $this->dispatch('toast', type: 'success', message: "Desa {$name} dihapus.");
    }

    protected function resolveDeleteTarget(): ?Model
    {
        return $this->confirmingDelete ? Area::query()->find($this->areaId) : null;
    }

    public function confirmDelete(NetworkDeletionService $deletionService): void
    {
        $area = Area::query()->findOrFail($this->areaId);
        Gate::authorize('delete', $area);
        $this->confirmingDelete = true;
        $this->errorMessage = null;
        $this->prepareDeletePlan($area, $deletionService);
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
        $this->resetDeletePlan();
    }

    public function deleteConfirmed(NetworkInfrastructureService $service)
    {
        $area = Area::query()->findOrFail($this->areaId);
        Gate::authorize('delete', $area);

        try {
            $name = $area->name;
            $service->deleteArea($area, Auth::user(), $this->deleteOptions);
            $this->resetDeletePlan();
            session()->flash('status', "Wilayah {$name} berhasil dihapus.");

            return redirect()->route('areas.index');
        } catch (DomainException $exception) {
            $this->deleteModalError = $exception->getMessage();
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());

            return null;
        }
    }

    public function render()
    {
        $area = Area::query()
            ->withCount(['villages', 'pops', 'olts', 'odcs', 'odps', 'customers'])
            ->findOrFail($this->areaId);

        Gate::authorize('view', $area);

        $villageSearch = trim($this->villageSearch);
        $villages = $area->villages()
            ->withCount(['customers', 'odps'])
            ->when($villageSearch !== '', function ($q) use ($villageSearch): void {
                $like = '%'.$villageSearch.'%';
                $q->where(fn ($sub) => $sub->where('name', 'like', $like)->orWhere('district', 'like', $like));
            })
            ->get();

        $pops = $area->pops()->withCount('olts')->orderBy('name')->get();

        $olts = $area->olts()
            ->with('pop:id,name,code')
            ->withCount('pons')
            ->orderBy('name')
            ->paginate(10);

        return view('livewire.areas.show', [
            'area' => $area,
            'villages' => $villages,
            'pops' => $pops,
            'olts' => $olts,
            'canManage' => Gate::allows('update', $area),
        ])->layout('components.layouts.app', [
            'title' => 'Detail Wilayah',
            'pageTitle' => $area->name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Wilayah', 'url' => route('areas.index')],
                ['label' => $area->name],
            ],
        ]);
    }
}
