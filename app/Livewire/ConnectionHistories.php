<?php

namespace App\Livewire;

use App\Enums\ConnectionHistoryAction;
use App\Models\CustomerConnectionHistory;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class ConnectionHistories extends Component
{
    use WithPagination;

    #[Url(except: '')]
    public string $search = '';

    #[Url(except: 'all')]
    public string $action = 'all';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function updatedAction(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        Gate::authorize('view-connection-history');

        $histories = CustomerConnectionHistory::query()
            ->with([
                'customer:id,name',
                'performedBy:id,name',
                'oldOdpPort:id,odp_id,port_number',
                'oldOdpPort.odp:id,name,code',
                'newOdpPort:id,odp_id,port_number',
                'newOdpPort.odp:id,name,code',
            ])
            ->when($this->search !== '', function ($query): void {
                $term = '%'.trim($this->search).'%';
                $query->where(function ($sub) use ($term): void {
                    $sub->where('reason', 'like', $term)
                        ->orWhere('notes', 'like', $term)
                        ->orWhereHas('customer', function ($customerQuery) use ($term): void {
                            $customerQuery->where('name', 'like', $term);
                        })
                        ->orWhereHas('newOdpPort.odp', fn ($odp) => $odp->where('code', 'like', $term)->orWhere('name', 'like', $term))
                        ->orWhereHas('oldOdpPort.odp', fn ($odp) => $odp->where('code', 'like', $term)->orWhere('name', 'like', $term));
                });
            })
            ->when($this->action !== 'all', fn ($query) => $query->where('action', $this->action))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20);

        return view('livewire.connection-histories', [
            'histories' => $histories,
            'actions' => ConnectionHistoryAction::cases(),
        ])->layout('components.layouts.app', [
            'title' => 'Riwayat Koneksi',
            'pageTitle' => 'Riwayat koneksi pelanggan',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Riwayat koneksi'],
            ],
        ]);
    }
}
