<?php

namespace App\Livewire\Odps;

use App\Enums\OdpStatus;
use App\Livewire\Concerns\HasNetworkDeleteModal;
use App\Models\Odp;
use App\Models\OdpNote;
use App\Models\OdpPhoto;
use App\Services\NetworkDeletionService;
use App\Services\OdpCapacityService;
use App\Services\OdpService;
use DomainException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\WithFileUploads;

class Show extends Component
{
    use HasNetworkDeleteModal, WithFileUploads;

    #[Locked]
    public int $odpId;

    public bool $confirmingDelete = false;

    public ?string $errorMessage = null;

    public string $noteBody = '';

    public ?int $editingNoteId = null;

    public string $editingNoteBody = '';

    public $photo = null;

    public string $photoCaption = '';

    public function mount(Odp $odp): void
    {
        Gate::authorize('view', $odp);
        $this->odpId = $odp->id;
    }

    public function setStatus(string $statusValue, OdpService $service): void
    {
        $odp = Odp::query()->findOrFail($this->odpId);
        Gate::authorize('update', $odp);

        $status = OdpStatus::tryFrom($statusValue);
        if (! $status) {
            return;
        }

        $updated = $service->updateOdpStatus($odp, $status, Auth::user());
        $this->errorMessage = null;
        $this->dispatch('toast', type: 'success', message: "Status ODP {$updated->name} diubah menjadi {$updated->status->value}.");
    }

    public function addNote(OdpService $service): void
    {
        $odp = Odp::query()->findOrFail($this->odpId);
        Gate::authorize('view', $odp);
        Gate::authorize('create', OdpNote::class);

        $validated = $this->validate([
            'noteBody' => ['required', 'string', 'max:2000'],
        ], [
            'noteBody.required' => 'Isi catatan wajib diisi.',
        ]);

        $service->createNote($odp, $validated['noteBody'], Auth::user());
        $this->reset('noteBody');
        $this->dispatch('toast', type: 'success', message: 'Catatan ODP berhasil ditambahkan.');
    }

    public function startEditNote(int $noteId): void
    {
        $note = OdpNote::query()->where('odp_id', $this->odpId)->findOrFail($noteId);
        Gate::authorize('update', $note);

        $this->editingNoteId = $note->id;
        $this->editingNoteBody = $note->body;
    }

    public function cancelEditNote(): void
    {
        $this->reset(['editingNoteId', 'editingNoteBody']);
    }

    public function saveEditedNote(OdpService $service): void
    {
        if ($this->editingNoteId === null) {
            return;
        }

        $note = OdpNote::query()->where('odp_id', $this->odpId)->findOrFail($this->editingNoteId);
        Gate::authorize('update', $note);

        $validated = $this->validate([
            'editingNoteBody' => ['required', 'string', 'max:2000'],
        ], [
            'editingNoteBody.required' => 'Isi catatan wajib diisi.',
        ]);

        $service->updateNote($note, $validated['editingNoteBody'], Auth::user());
        $this->reset(['editingNoteId', 'editingNoteBody']);
        $this->dispatch('toast', type: 'success', message: 'Catatan ODP berhasil diperbarui.');
    }

    public function uploadPhoto(OdpService $service): void
    {
        $odp = Odp::query()->findOrFail($this->odpId);
        Gate::authorize('view', $odp);
        Gate::authorize('create', OdpPhoto::class);

        $validated = $this->validate([
            'photo' => ['required', 'file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'photoCaption' => ['nullable', 'string', 'max:255'],
        ], [
            'photo.required' => 'File foto wajib dipilih.',
            'photo.image' => 'File harus berupa gambar yang valid.',
            'photo.mimes' => 'Format foto harus JPG, JPEG, PNG, atau WEBP.',
            'photo.max' => 'Ukuran foto maksimal 5 MB.',
        ]);

        $service->storePhoto($odp, $this->photo, $validated['photoCaption'] ?? null, Auth::user());
        $this->reset(['photo', 'photoCaption']);
        $this->dispatch('toast', type: 'success', message: 'Foto ODP berhasil diunggah.');
    }

    public function deletePhoto(int $photoId, OdpService $service): void
    {
        $photo = OdpPhoto::query()->where('odp_id', $this->odpId)->findOrFail($photoId);
        Gate::authorize('delete', $photo);

        $service->deletePhoto($photo, Auth::user());
        $this->dispatch('toast', type: 'success', message: 'Foto ODP berhasil dihapus.');
    }

    protected function resolveDeleteTarget(): ?Model
    {
        return $this->confirmingDelete ? Odp::query()->find($this->odpId) : null;
    }

    public function confirmDelete(NetworkDeletionService $deletionService): void
    {
        $odp = Odp::query()->findOrFail($this->odpId);
        Gate::authorize('delete', $odp);
        $this->confirmingDelete = true;
        $this->errorMessage = null;
        $this->prepareDeletePlan($odp, $deletionService);
    }

    public function cancelDelete(): void
    {
        $this->confirmingDelete = false;
        $this->resetDeletePlan();
    }

    public function deleteConfirmed(OdpService $service)
    {
        $odp = Odp::query()->findOrFail($this->odpId);
        Gate::authorize('delete', $odp);

        try {
            $name = $odp->name;
            $service->deleteOdp($odp, Auth::user(), $this->deleteOptions);
            $this->resetDeletePlan();
            session()->flash('status', "ODP {$name} berhasil dihapus.");

            return redirect()->route('odps.index');
        } catch (DomainException $exception) {
            $this->deleteModalError = $exception->getMessage();
            $this->errorMessage = $exception->getMessage();
            $this->dispatch('toast', type: 'error', message: $exception->getMessage());

            return null;
        }
    }

    #[On('optical-power-recorded')]
    public function refreshAfterOpticalRecord(): void
    {
        // Trigger re-render so latest optical values and history refresh immediately.
    }

    public function render(OdpCapacityService $capacityService)
    {
        $odp = Odp::query()
            ->with([
                'odc:id,name,code',
                'village:id,name,district,regency',
                'pon:id,olt_id,pon_number,label,sfp_type,sfp_tx_power_dbm',
                'pon.olt:id,area_id,pop_id,name,code',
                'pon.olt.pop:id,name,code',
                'pon.olt.area:id,name,code',
                'ports' => fn ($query) => $query->orderBy('port_number'),
                'notes' => fn ($query) => $query->with('user:id,name')->latest(),
                'photos' => fn ($query) => $query->with('uploadedBy:id,name')->latest(),
                'capacityHistories' => fn ($query) => $query->with('recordedBy:id,name')->latest('recorded_at')->limit(5),
                'opticalPowerHistories' => fn ($query) => $query->with(['customer:id,name', 'recordedBy:id,name'])->limit(15),
            ])
            ->findOrFail($this->odpId);

        Gate::authorize('view', $odp);

        $capacity = $capacityService->calculateForOdp($odp);

        return view('livewire.odps.show', [
            'odp' => $odp,
            'capacity' => $capacity,
            'canManageOdp' => Gate::allows('update', $odp),
            'canAddNote' => Gate::allows('create', OdpNote::class),
            'canUploadPhoto' => Gate::allows('create', OdpPhoto::class),
        ])->layout('components.layouts.app', [
            'title' => 'Detail ODP',
            'pageTitle' => $odp->name,
            'breadcrumbs' => [
                ['label' => 'Dashboard', 'url' => route('dashboard')],
                ['label' => 'ODP', 'url' => route('odps.index')],
                ['label' => $odp->name],
            ],
        ]);
    }
}
