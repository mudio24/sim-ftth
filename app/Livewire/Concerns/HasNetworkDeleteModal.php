<?php

namespace App\Livewire\Concerns;

use App\Services\NetworkDeletionService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait HasNetworkDeleteModal
{
    /**
     * @var array<string, mixed>|null
     */
    public ?array $deletePlan = null;

    /**
     * @var list<string>
     */
    public array $deleteOptions = [];

    /**
     * @var list<string>
     */
    public array $previousDeleteOptions = [];

    public ?string $deleteModalError = null;

    abstract protected function resolveDeleteTarget(): ?Model;

    protected function prepareDeletePlan(?Model $target, NetworkDeletionService $service): void
    {
        $this->deleteModalError = null;

        if (! $target) {
            $this->resetDeletePlan();

            return;
        }

        $plan = $service->inspect($target, Auth::user());
        $this->deletePlan = $plan;
        $this->deleteOptions = $plan['auto_selected'];
        $this->previousDeleteOptions = $this->deleteOptions;
    }

    protected function resetDeletePlan(): void
    {
        $this->deletePlan = null;
        $this->deleteOptions = [];
        $this->previousDeleteOptions = [];
        $this->deleteModalError = null;
    }

    public function updatedDeleteOptions(): void
    {
        $target = $this->resolveDeleteTarget();
        if (! $target) {
            return;
        }

        $current = array_values(array_unique(array_filter($this->deleteOptions, fn ($item): bool => is_string($item) && $item !== '')));
        $added = array_values(array_diff($current, $this->previousDeleteOptions));

        // Jaga pilihan eksklusif pada POP (detach_olts vs olts) dan ODC (detach_odps vs odps)
        $exclusivePairs = [
            ['detach_olts', 'olts'],
            ['detach_odps', 'odps'],
        ];

        foreach ($exclusivePairs as [$safeKey, $destructiveKey]) {
            if (in_array($safeKey, $current, true) && in_array($destructiveKey, $current, true)) {
                if (in_array($safeKey, $added, true)) {
                    $current = array_values(array_diff($current, [$destructiveKey]));
                } else {
                    $current = array_values(array_diff($current, [$safeKey]));
                }
            }
        }

        // Bila opsi induk dihapus dari centangan (olts / odps), kosongkan opsi turunannya
        $service = app(NetworkDeletionService::class);
        $plan = $service->inspect($target, Auth::user(), $current);
        $visibleKeys = array_column($plan['items'], 'key');
        $current = array_values(array_intersect($current, $visibleKeys));

        $this->deleteOptions = $current;
        $this->previousDeleteOptions = $current;
        $this->deletePlan = $service->inspect($target, Auth::user(), $current);
        $this->deleteModalError = null;
    }

    public function selectAllDeleteOptions(): void
    {
        $target = $this->resolveDeleteTarget();
        if (! $target || ! is_array($this->deletePlan) || ! ($this->deletePlan['can_cascade'] ?? false)) {
            return;
        }

        $keys = array_column($this->deletePlan['items'] ?? [], 'key');
        $this->deleteOptions = array_values(array_unique($keys));
        $this->previousDeleteOptions = $this->deleteOptions;
        $this->deletePlan = app(NetworkDeletionService::class)->inspect($target, Auth::user(), $this->deleteOptions);
        $this->deleteModalError = null;
    }

    public function clearDeleteOptions(): void
    {
        $target = $this->resolveDeleteTarget();
        if (! $target) {
            return;
        }

        $this->deleteOptions = [];
        $this->previousDeleteOptions = [];
        $this->deletePlan = app(NetworkDeletionService::class)->inspect($target, Auth::user(), []);
        $this->deleteModalError = null;
    }
}
