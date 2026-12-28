<?php

namespace App\Livewire\ImportExport;

use App\Enums\ImportBatchStatus;
use App\Enums\ImportEntityType;
use App\Models\ImportBatch;
use App\Services\SqlBackupService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

class Index extends Component
{
    use WithPagination;

    #[Url(except: 'all')]
    public string $entityFilter = 'all';

    #[Url(except: 'all')]
    public string $statusFilter = 'all';

    #[Url(as: 'metode', except: 'excel')]
    public string $method = 'excel';

    public function setMethod(string $method): void
    {
        $this->method = $method === 'sql' && Gate::allows('manage-sql-backup') ? 'sql' : 'excel';
    }

    public function mount(): void
    {
        Gate::authorize('viewAny', ImportBatch::class);
    }

    public function updatedEntityFilter(): void
    {
        $this->resetPage();
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage();
    }

    public function render(SqlBackupService $sqlBackup)
    {
        Gate::authorize('viewAny', ImportBatch::class);

        $canImportData = Gate::allows('import-data');
        $canExportData = Gate::allows('export-data');
        $canManageSql = Gate::allows('manage-sql-backup');
        $canUseExcel = $canImportData || $canExportData;
        $method = $this->method === 'sql' && $canManageSql
            ? 'sql'
            : ($canUseExcel ? 'excel' : ($canManageSql ? 'sql' : 'excel'));
        $this->method = $method;

        $batches = ImportBatch::query()
            ->with('user')
            ->when(
                $this->entityFilter !== 'all',
                fn ($query) => $query->where('entity_type', $this->entityFilter),
            )
            ->when(
                $this->statusFilter !== 'all',
                fn ($query) => $query->where('status', $this->statusFilter),
            )
            ->latest('id')
            ->paginate(10);

        return view('livewire.import-export.index', [
            'batches' => $batches,
            'entityTypes' => ImportEntityType::cases(),
            'batchStatuses' => ImportBatchStatus::cases(),
            'exportItems' => [
                ['key' => 'areas', 'label' => 'Export Wilayah', 'desc' => 'Data wilayah beserta jumlah OLT, ODP, dan pelanggan'],
                ['key' => 'olts', 'label' => 'Export OLT', 'desc' => 'Data OLT, merek, model, IP, koordinat, dan jumlah PON'],
                ['key' => 'pons', 'label' => 'Export PON', 'desc' => 'Daftar PON per OLT beserta jumlah ODP terkait'],
                ['key' => 'odps', 'label' => 'Export ODP', 'desc' => 'Data ODP lengkap dengan status dan kapasitas port aktual'],
                ['key' => 'ports', 'label' => 'Export Port ODP', 'desc' => 'Detail seluruh port ODP, status, dan pelanggan aktif'],
                ['key' => 'customers', 'label' => 'Export Pelanggan', 'desc' => 'Data pelanggan, paket, status, ODP, port, dan SN ONU'],
            ],
            'canImportData' => $canImportData,
            'canExportData' => $canExportData,
            'canManageSql' => $canManageSql,
            'method' => $method,
            'safetyBackups' => $method === 'sql' ? $sqlBackup->listSafetyBackups() : [],
        ])->layout('components.layouts.app', [
            'title' => 'Import & Export Excel',
            'pageTitle' => 'Import dan Export Data Excel',
            'pageDescription' => 'Unduh template resmi, import/export Excel bertahap, serta backup & restore SQL SIM FTTH.',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Import/Export'],
            ],
        ]);
    }
}
