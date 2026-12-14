<?php

namespace App\Livewire\Pons;

use App\Models\Olt;
use App\Models\Pon;
use App\Services\NetworkInfrastructureService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: '')]
    public string $oltId = '';

    #[Url(except: 'all')]
    public string $status = 'all';

    public ?int $confirmingDeleteId = null;

    public string $confirmingDeleteLabel = '';

    public ?string $errorMessage = null;

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedOltId(): void
    {
        $this->resetPage();
    }

    public function updatedStatus(): void
    {
        $this->resetPage();
    }

    public function toggleStatus(int $ponId, NetworkInfrastructureService $service): void
    {
        $pon = Pon::query()->findOrFail($ponId);
        Gate::authorize('update', $pon);

        $updated = $service->togglePonStatus($pon, Auth::user());
        $this->errorMessage = null;

        $this->dispatch('toast', type: 'success', message: $updated->is_active
            ? "PON {$updated->pon_number} diaktifkan."
            : "PON {$updated->pon_number} dinonaktifkan.");
    }

    public function confirmDelete(int $ponId): void
    {
        $pon = Pon::query()->with('olt:id,name')->findOrFail($ponId);
        Gate::authorize('delete', $pon);

        $this->confirmingDeleteId = $pon->id;
        $this->confirmingDeleteLabel = 'PON '.$pon->pon_number.($pon->olt ? ' ('.$pon->olt->name.')' : '');
        $this->errorMessage = null;
    }

    public function cancelDelete(): void
    {
        $this->reset(['confirmingDeleteId', 'confirmingDeleteLabel']);
    }

    public function deleteConfirmed(NetworkInfrastructureService $service): void
    {
        if ($this->confirmingDeleteId === null) {
            return;
        }

        $pon = Pon::query()->findOrFail($this->confirmingDeleteId);
        Gate::authorize('delete', $pon);

        try {
            $label = $this->confirmingDeleteLabel;
            $service->deletePon($pon, Auth::user());
            $this->reset(['confirmingDeleteId', 'confirmingDeleteLabel', 'errorMessage']);
            $this->dispatch('toast', type: 'success', message: "{$label} berhasil dihapus.");
        } catch (DomainException $exception) {
            $this->reset(['confirmingDeleteId', 'confirmingDeleteLabel']);
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function render()
    {
        Gate::authorize('viewAny', Pon::class);

        $pons = Pon::query()
            ->with(['olt:id,area_id,name,code', 'olt.area:id,name'])
            ->withCount('odps')
            ->when($this->search !== '', function ($query): void {
                $raw = trim($this->search);
                $term = '%'.$raw.'%';
                $query->where(function ($sub) use ($raw, $term): void {
                    $sub->where('label', 'like', $term)
                        ->orWhereHas('olt', function ($oltQuery) use ($term): void {
                            $oltQuery->where('name', 'like', $term)
                                ->orWhere('code', 'like', $term);
                        });

                    if (ctype_digit($raw)) {
                        $sub->orWhere('pon_number', (int) $raw);
                    }
                });
            })
            ->when($this->oltId !== '', fn ($query) => $query->where('olt_id', (int) $this->oltId))
            ->when($this->status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($this->status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('olt_id')
            ->orderBy('pon_number')
            ->paginate(15);

        $olts = Olt::query()->orderBy('name')->get(['id', 'name', 'code']);

        return view('livewire.pons.index', [
            'pons' => $pons,
            'olts' => $olts,
            'canManage' => Gate::allows('create', Pon::class),
        ])->layout('components.layouts.app', [
            'title' => 'Data PON',
            'pageTitle' => 'Manajemen PON',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'PON'],
            ],
        ]);
    }
}
