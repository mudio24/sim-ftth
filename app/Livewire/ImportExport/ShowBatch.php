<?php

namespace App\Livewire\ImportExport;

use App\Models\ImportBatch;
use Illuminate\Support\Facades\Gate;
use Livewire\Component;
use Livewire\WithPagination;

class ShowBatch extends Component
{
    use WithPagination;

    public ImportBatch $batch;

    public function mount(ImportBatch $batch): void
    {
        Gate::authorize('view', $batch);
        $this->batch = $batch->load('user');
    }

    public function render()
    {
        Gate::authorize('view', $this->batch);

        $errors = $this->batch->errors()->paginate(25);

        return view('livewire.import-export.show-batch', [
            'errors' => $errors,
        ])->layout('components.layouts.app', [
            'title' => 'Detail Batch Import #'.$this->batch->id,
            'pageTitle' => 'Hasil Batch Import #'.$this->batch->id,
            'pageDescription' => 'Ringkasan hasil eksekusi import dan daftar baris gagal untuk perbaikan serta import ulang.',
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'Import/Export', 'url' => route('import-export.index')],
                ['label' => 'Batch #'.$this->batch->id],
            ],
        ]);
    }
}
