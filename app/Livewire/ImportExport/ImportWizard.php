<?php

namespace App\Livewire\ImportExport;

use App\Enums\ImportEntityType;
use App\Models\ImportBatch;
use App\Services\Excel\EntityImportService;
use App\Services\Excel\ExcelWorkbookReaderService;
use App\Services\Excel\ImportSchemaRegistry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;
use Throwable;

class ImportWizard extends Component
{
    use WithFileUploads;

    public string $entityType = ImportEntityType::Areas->value;

    public mixed $upload = null;

    public ?string $storedPath = null;

    public string $originalFilename = '';

    /** @var list<string> */
    public array $availableSheets = [];

    public string $selectedSheet = '';

    /** @var list<string> */
    public array $headers = [];

    /** @var array<string, string|null> */
    public array $columnMapping = [];

    /** @var array<string, mixed>|null */
    public ?array $previewReport = null;

    /** @var list<string> */
    public array $workbookWarnings = [];

    public ?string $errorMessage = null;

    public bool $isAnalyzed = false;

    public function mount(): void
    {
        Gate::authorize('create', ImportBatch::class);
    }

    public function updatedEntityType(): void
    {
        $this->isAnalyzed = false;
        $this->previewReport = null;

        if ($this->storedPath !== null && $this->headers !== []) {
            $type = $this->resolveEntityType();
            $this->columnMapping = app(ImportSchemaRegistry::class)->suggestMapping($type, $this->headers);
        }
    }

    public function processUpload(ExcelWorkbookReaderService $reader, ImportSchemaRegistry $registry): void
    {
        Gate::authorize('create', ImportBatch::class);
        $this->resetErrorBag();
        $this->errorMessage = null;

        $this->validate([
            'entityType' => ['required', 'in:areas,olts,pons,odps,customers'],
            'upload' => ['required', 'file', 'mimes:xlsx,xls,csv', 'max:10240'],
        ], [
            'upload.required' => 'Pilih file Excel (.xlsx/.xls/.csv) terlebih dahulu.',
            'upload.mimes' => 'Format file harus berupa .xlsx, .xls, atau .csv.',
            'upload.max' => 'Ukuran file maksimal 10 MB.',
        ]);

        try {
            $extension = strtolower($this->upload->getClientOriginalExtension() ?: 'xlsx');
            $filename = sprintf('%s_%s.%s', now()->format('Ymd_His'), Str::random(10), $extension);
            $path = $this->upload->storeAs('imports', $filename, 'local');

            if (! is_string($path) || $path === '') {
                $this->errorMessage = 'Gagal menyimpan file upload ke penyimpanan lokal.';

                return;
            }

            $sheets = $reader->listSheets($path);
            if ($sheets === []) {
                $this->errorMessage = 'File tidak memiliki worksheet yang dapat dibaca.';

                return;
            }

            $this->storedPath = $path;
            $this->originalFilename = $this->upload->getClientOriginalName();
            $this->availableSheets = $sheets;
            $this->selectedSheet = $sheets[0];

            $this->loadSheetHeaders($reader, $registry);
        } catch (Throwable $e) {
            $this->errorMessage = 'Gagal membaca file Excel: '.$e->getMessage();
        }
    }

    public function updatedSelectedSheet(ExcelWorkbookReaderService $reader, ImportSchemaRegistry $registry): void
    {
        if ($this->storedPath === null || $this->selectedSheet === '') {
            return;
        }

        $this->loadSheetHeaders($reader, $registry);
    }

    public function generatePreview(EntityImportService $importService): void
    {
        Gate::authorize('create', ImportBatch::class);
        $this->errorMessage = null;

        if ($this->storedPath === null || $this->selectedSheet === '') {
            $this->errorMessage = 'Unggah file Excel terlebih dahulu sebelum melakukan preview.';

            return;
        }

        try {
            $report = $importService->analyze(
                $this->resolveEntityType(),
                $this->storedPath,
                $this->selectedSheet,
                $this->columnMapping,
                25,
            );

            $this->previewReport = $report;
            $this->workbookWarnings = $report['warnings'];
            $this->isAnalyzed = true;
        } catch (Throwable $e) {
            $this->isAnalyzed = false;
            $this->previewReport = null;
            $this->errorMessage = $e->getMessage();
        }
    }

    public function executeImport(EntityImportService $importService)
    {
        Gate::authorize('create', ImportBatch::class);
        $this->errorMessage = null;

        if (! $this->isAnalyzed || $this->storedPath === null || $this->selectedSheet === '') {
            $this->errorMessage = 'Jalankan preview dan validasi data terlebih dahulu sebelum konfirmasi import.';

            return null;
        }

        try {
            $batch = $importService->execute(
                $this->resolveEntityType(),
                $this->originalFilename,
                $this->storedPath,
                $this->selectedSheet,
                $this->columnMapping,
                Auth::user(),
            );

            session()->flash('status', sprintf(
                'Import %s selesai: %d berhasil, %d duplikat/dilewati, %d gagal.',
                $batch->entity_type->label(),
                $batch->imported_rows,
                $batch->skipped_rows,
                $batch->failed_rows,
            ));

            return $this->redirectRoute('import-export.batches.show', $batch, navigate: false);
        } catch (Throwable $e) {
            $this->errorMessage = 'Import gagal dijalankan: '.$e->getMessage();

            return null;
        }
    }

    public function resetWizard(): void
    {
        $this->reset([
            'upload',
            'storedPath',
            'originalFilename',
            'availableSheets',
            'selectedSheet',
            'headers',
            'columnMapping',
            'previewReport',
            'workbookWarnings',
            'errorMessage',
            'isAnalyzed',
        ]);
    }

    private function loadSheetHeaders(ExcelWorkbookReaderService $reader, ImportSchemaRegistry $registry): void
    {
        $sheetData = $reader->readSheet($this->storedPath, $this->selectedSheet);
        $entityType = $this->resolveEntityType();

        $this->headers = $sheetData['headers'];
        $this->columnMapping = $registry->suggestMapping($entityType, $this->headers);
        $this->workbookWarnings = $registry->detectWorkbookWarnings(
            $entityType,
            $sheetData['sheet_name'],
            $this->headers,
            $sheetData['raw_sample_rows'],
        );
        $this->previewReport = null;
        $this->isAnalyzed = false;
    }

    private function resolveEntityType(): ImportEntityType
    {
        return ImportEntityType::from($this->entityType);
    }

    public function render(ImportSchemaRegistry $registry)
    {
        Gate::authorize('create', ImportBatch::class);

        $entityType = $this->resolveEntityType();
        $fields = $registry->fieldsFor($entityType);
        $safeHeaders = array_values(array_filter(
            $this->headers,
            static fn (string $header): bool => ! $registry->isSensitiveCredentialHeader($header),
        ));

        return view('livewire.import-export.wizard', [
            'entityTypes' => ImportEntityType::cases(),
            'currentEntity' => $entityType,
            'fields' => $fields,
            'safeHeaders' => $safeHeaders,
        ])->layout('components.layouts.app', [
            'title' => 'Wizard Import Excel',
            'pageTitle' => 'Import Data Excel SIM FTTH',
            'pageDescription' => 'Unggah workbook Excel, pilih worksheet, petakan kolom, periksa hasil validasi baris per baris, lalu konfirmasi import.',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Import/Export', 'url' => route('import-export.index')],
                ['label' => 'Wizard Import'],
            ],
        ]);
    }
}
