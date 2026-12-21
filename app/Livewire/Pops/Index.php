<?php

namespace App\Livewire\Pops;

use App\Livewire\Concerns\HasNetworkDeleteModal;
use App\Models\Area;
use App\Models\Pop;
use App\Services\NetworkDeletionService;
use App\Services\NetworkInfrastructureService;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use HasNetworkDeleteModal, WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $areaId = '';

    #[Url(except: 'all')]
    public string $status = 'all';

    public ?int $confirmingDeleteId = null;

    public string $confirmingDeleteName = '';

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAreaId(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function toggleStatus(int $popId, NetworkInfrastructureService $service): void
    {
        $pop = Pop::query()->findOrFail($popId);
        Gate::authorize('update', $pop);

        $updated = $service->togglePopStatus($pop, Auth::user());
        $this->errorMessage = null;

        $this->dispatch('toast', type: 'success', message: $updated->is_active
            ? "POP {$updated->name} diaktifkan."
            : "POP {$updated->name} dinonaktifkan.");
    }

    protected function resolveDeleteTarget(): ?Model
    {
        return $this->confirmingDeleteId !== null
            ? Pop::query()->find($this->confirmingDeleteId)
            : null;
    }

    public function confirmDelete(int $popId, NetworkDeletionService $deletionService): void
    {
        $pop = Pop::query()->findOrFail($popId);
        Gate::authorize('delete', $pop);

        $this->confirmingDeleteId = $pop->id;
        $this->confirmingDeleteName = $pop->name;
        $this->errorMessage = null;
        $this->prepareDeletePlan($pop, $deletionService);
    }

    public function cancelDelete(): void
    {
        $this->reset(['confirmingDeleteId', 'confirmingDeleteName']);
        $this->resetDeletePlan();
    }

    public function deleteConfirmed(NetworkInfrastructureService $service): void
    {
        if ($this->confirmingDeleteId === null) {
            return;
        }

        $pop = Pop::query()->findOrFail($this->confirmingDeleteId);
        Gate::authorize('delete', $pop);

        try {
            $name = $pop->name;
            $service->deletePop($pop, Auth::user(), $this->deleteOptions);
            $this->reset(['confirmingDeleteId', 'confirmingDeleteName', 'errorMessage']);
            $this->resetDeletePlan();
            $this->dispatch('toast', type: 'success', message: "POP {$name} berhasil dihapus.");
        } catch (DomainException $exception) {
            $this->deleteModalError = $exception->getMessage();
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function render()
    {
        Gate::authorize('viewAny', Pop::class);

        $search = trim($this->search);

        $pops = Pop::query()
            ->with('area:id,name,code')
            ->withCount(['olts', 'pons'])
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhere('address', 'like', $like)
                        ->orWhereHas('area', fn ($aq) => $aq->where('name', 'like', $like)->orWhere('code', 'like', $like));
                });
            })
            ->when($this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('name')
            ->paginate(15);

        return view('livewire.pops.index', [
            'pops' => $pops,
            'areas' => Area::query()->orderBy('name')->get(['id', 'name', 'code']),
            'canManage' => Gate::allows('create', Pop::class),
        ])->layout('components.layouts.app', [
            'title' => 'Manajemen POP',
            'pageTitle' => 'Manajemen POP',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'POP'],
            ],
        ]);
    }
}
