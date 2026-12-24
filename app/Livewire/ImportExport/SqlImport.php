<?php

namespace App\Livewire\ImportExport;

use App\Services\SqlBackupService;
use DomainException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Livewire\Component;
use Livewire\WithFileUploads;

class SqlImport extends Component
{
    use WithFileUploads;

    public $sqlFile = null;

    public ?string $stagedPath = null;

    public ?string $originalFilename = null;

    public ?int $fileSizeBytes = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $analysis = null;

    public bool $confirmed = false;

    /**
     * @var array{executed: int, ignored: int, tables: list<string>, has_ddl: bool, backup_file: string}|null
     */
    public ?array $result = null;

    public ?string $errorMessage = null;

    public function mount(): void
    {
        Gate::authorize('manage-sql-backup');
    }

    public function preview(SqlBackupService $sqlBackup): void
    {
        Gate::authorize('manage-sql-backup');
        $this->errorMessage = null;
        $this->result = null;
        $this->confirmed = false;

        $this->validate([
            'sqlFile' => ['required', 'file', 'max:20480'],
        ], [
            'sqlFile.required' => 'Pilih file SQL (.sql) terlebih dahulu.',
            'sqlFile.file' => 'Upload harus berupa file yang valid.',
            'sqlFile.max' => 'Ukuran file SQL maksimal 20 MB.',
        ]);

        $originalName = $this->sqlFile->getClientOriginalName();
        $extension = strtolower((string) pathinfo($originalName, PATHINFO_EXTENSION));
        if (! in_array($extension, ['sql', 'txt'], true)) {
            $this->addError('sqlFile', 'Format file harus .sql atau .txt yang berisi perintah SQL.');

            return;
        }

        $this->cleanupStagedFile();

        $filename = 'sql-import-'.now()->format('YmdHis').'-'.Str::random(10).'.sql';
        $storedPath = $this->sqlFile->storeAs('sql-imports', $filename, 'local');
        $contents = Storage::disk('local')->get($storedPath);

        if (! is_string($contents)) {
            Storage::disk('local')->delete($storedPath);
            $this->errorMessage = 'Gagal membaca isi file SQL yang diunggah.';

            return;
        }

        $this->stagedPath = $storedPath;
        $this->originalFilename = $originalName;
        $this->fileSizeBytes = strlen($contents);
        $this->analysis = $sqlBackup->analyzeSql($contents);
        $this->sqlFile = null;
    }

    public function execute(SqlBackupService $sqlBackup): void
    {
        Gate::authorize('manage-sql-backup');
        $this->errorMessage = null;
        $this->resetValidation();

        if ($this->stagedPath === null || ! Storage::disk('local')->exists($this->stagedPath)) {
            $this->errorMessage = 'File SQL belum diunggah atau sudah kedaluwarsa. Silakan unggah ulang.';

            return;
        }

        if (! $this->confirmed) {
            $this->addError('confirmed', 'Centang konfirmasi terlebih dahulu sebelum menjalankan import SQL.');

            return;
        }

        $contents = Storage::disk('local')->get($this->stagedPath);
        if (! is_string($contents)) {
            $this->errorMessage = 'Gagal membaca file SQL sementara.';

            return;
        }

        try {
            $this->result = $sqlBackup->executeImport(
                $contents,
                Auth::user(),
                $this->originalFilename ?? basename($this->stagedPath),
            );
            $this->cleanupStagedFile();
            $this->analysis = null;
            $this->confirmed = false;
            $this->dispatch('toast', type: 'success', message: "Import SQL selesai ({$this->result['executed']} statement dijalankan).");
        } catch (DomainException $exception) {
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());
        }
    }

    public function resetUpload(): void
    {
        $this->cleanupStagedFile();
        $this->reset(['sqlFile', 'stagedPath', 'originalFilename', 'fileSizeBytes', 'analysis', 'confirmed', 'result', 'errorMessage']);
        $this->resetValidation();
    }

    public function render(SqlBackupService $sqlBackup)
    {
        Gate::authorize('manage-sql-backup');

        return view('livewire.import-export.sql-import', [
            'safetyBackups' => $sqlBackup->listSafetyBackups(),
        ])
            ->layout('components.layouts.app', [
                'title' => 'Import SQL',
                'pageTitle' => 'Import File SQL (.sql)',
                'pageDescription' => 'Periksa dan preview file SQL sebelum dijalankan ke database SIM FTTH (khusus Admin).',
                'breadcrumbs' => [
                    ['label' => 'Dashboard', 'url' => route('dashboard')],
                    ['label' => 'Import/Export', 'url' => route('import-export.index', ['metode' => 'sql'])],
                    ['label' => 'Import SQL'],
                ],
            ]);
    }

    private function cleanupStagedFile(): void
    {
        if ($this->stagedPath !== null && Storage::disk('local')->exists($this->stagedPath)) {
            Storage::disk('local')->delete($this->stagedPath);
        }
    }
}
