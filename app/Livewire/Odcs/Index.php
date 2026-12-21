<?php

namespace App\Livewire\Odcs;

use App\Enums\OdpStatus;
use App\Livewire\Concerns\HasNetworkDeleteModal;
use App\Models\Area;
use App\Models\Odc;
use App\Models\Olt;
use App\Models\Pon;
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

    #[Url(except: '')]
    public string $popId = '';

    #[Url(except: '')]
    public string $oltId = '';

    #[Url(except: '')]
    public string $ponId = '';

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
        $this->popId = '';
        $this->oltId = '';
        $this->ponId = '';
        $this->resetPage();
    }

    public function updatedPopId(): void
    {
        $this->oltId = '';
        $this->ponId = '';
        $this->resetPage();
    }

    public function updatedOltId(): void
    {
        $this->ponId = '';
        $this->resetPage();
    }

    public function updatedPonId(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    protected function resolveDeleteTarget(): ?Model
    {
        return $this->confirmingDeleteId !== null
            ? Odc::query()->find($this->confirmingDeleteId)
            : null;
    }

    public function confirmDelete(int $odcId, NetworkDeletionService $deletionService): void
    {
        $odc = Odc::query()->findOrFail($odcId);
        Gate::authorize('delete', $odc);

        $this->confirmingDeleteId = $odc->id;
        $this->confirmingDeleteName = $odc->name;
        $this->errorMessage = null;
        $this->prepareDeletePlan($odc, $deletionService);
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

        $odc = Odc::query()->findOrFail($this->confirmingDeleteId);
        Gate::authorize('delete', $odc);

        try {
            $name = $odc->name;
            $service->deleteOdc($odc, Auth::user(), $this->deleteOptions);
            $this->reset(['confirmingDeleteId', 'confirmingDeleteName', 'errorMessage']);
            $this->resetDeletePlan();
            $this->dispatch('toast', type: 'success', message: "ODC {$name} berhasil dihapus.");
        } catch (DomainException $exception) {
            $this->deleteModalError = $exception->getMessage();
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function render()
    {
        Gate::authorize('viewAny', Odc::class);

        $search = trim($this->search);

        $odcs = Odc::query()
            ->with([
                'area:id,name,code',
                'village:id,name,district',
                'pon:id,olt_id,pon_number,label',
                'pon.olt:id,area_id,pop_id,name,code',
                'pon.olt.pop:id,name,code',
            ])
            ->withCount('odps')
            ->when($search !== '', function ($query) use ($search): void {
                $like = '%'.$search.'%';
                $query->where(function ($sub) use ($like): void {
                    $sub->where('name', 'like', $like)
                        ->orWhere('code', 'like', $like)
                        ->orWhere('address', 'like', $like)
                        ->orWhereHas('village', fn ($vq) => $vq->where('name', 'like', $like))
                        ->orWhereHas('pon.olt', fn ($oq) => $oq->where('name', 'like', $like)->orWhere('code', 'like', $like))
                        ->orWhereHas('pon.olt.pop', fn ($pq) => $pq->where('name', 'like', $like)->orWhere('code', 'like', $like));
                });
            })
            ->when($this->areaId !== '', fn ($query) => $query->where('area_id', (int) $this->areaId))
            ->when($this->popId !== '', fn ($query) => $query->whereHas('pon.olt', fn ($oq) => $oq->where('pop_id', (int) $this->popId)))
            ->when($this->oltId !== '', fn ($query) => $query->whereHas('pon', fn ($pq) => $pq->where('olt_id', (int) $this->oltId)))
            ->when($this->ponId !== '', fn ($query) => $query->where('pon_id', (int) $this->ponId))
            ->when($this->status !== 'all', fn ($query) => $query->where('status', $this->status))
            ->orderBy('name')
            ->paginate(15);

        $areas = Area::query()->orderBy('name')->get(['id', 'name', 'code']);
        $pops = Pop::query()
            ->when($this->areaId !== '', fn ($q) => $q->where('area_id', (int) $this->areaId))
            ->orderBy('name')
            ->get(['id', 'area_id', 'name', 'code']);
        $olts = Olt::query()
            ->when($this->areaId !== '', fn ($q) => $q->where('area_id', (int) $this->areaId))
            ->when($this->popId !== '', fn ($q) => $q->where('pop_id', (int) $this->popId))
            ->get(['id', 'name', 'code'])
            ->sortBy('name', SORT_NATURAL | SORT_FLAG_CASE)
            ->values();
        $pons = Pon::query()
            ->with('olt:id,name')
            ->when($this->oltId !== '', fn ($q) => $q->where('olt_id', (int) $this->oltId))
            ->when($this->oltId === '' && $this->popId !== '', fn ($q) => $q->whereHas('olt', fn ($oq) => $oq->where('pop_id', (int) $this->popId)))
            ->when($this->oltId === '' && $this->popId === '' && $this->areaId !== '', fn ($q) => $q->whereHas('olt', fn ($oq) => $oq->where('area_id', (int) $this->areaId)))
            ->orderBy('olt_id')
            ->orderBy('pon_number')
            ->get(['id', 'olt_id', 'pon_number'])
            ->sortBy(fn (Pon $p): string => ($p->olt?->name ?? '').'|'.str_pad((string) $p->pon_number, 6, '0', STR_PAD_LEFT), SORT_NATURAL | SORT_FLAG_CASE)
            ->values();

        return view('livewire.odcs.index', [
            'odcs' => $odcs,
            'areas' => $areas,
            'pops' => $pops,
            'olts' => $olts,
            'pons' => $pons,
            'statuses' => OdpStatus::cases(),
            'canManage' => Gate::allows('create', Odc::class),
        ])->layout('components.layouts.app', [
            'title' => 'Manajemen ODC',
            'pageTitle' => 'Manajemen ODC',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'ODC'],
            ],
        ]);
    }
}
