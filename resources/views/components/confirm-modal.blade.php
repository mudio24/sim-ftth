@props([
    'open' => false,
    'title' => 'Konfirmasi penghapusan',
    'message' => 'Apakah Anda yakin ingin menghapus data ini?',
    'confirmAction' => 'deleteConfirmed',
    'cancelAction' => 'cancelDelete',
    'confirmLabel' => 'Ya, hapus',
    'deletePlan' => null,
    'selectedOptions' => [],
    'modalError' => null,
])

@if ($open)
    @php
        $planItems = is_array($deletePlan) ? ($deletePlan['items'] ?? []) : [];
        $canCascade = is_array($deletePlan) ? (bool) ($deletePlan['can_cascade'] ?? false) : false;
        $autoSelected = is_array($deletePlan) ? ($deletePlan['auto_selected'] ?? []) : [];
        $showCheckboxes = $planItems !== [] && ($canCascade || $autoSelected !== []);
        $hasExclusiveGroup = collect($planItems)->contains(fn (array $item): bool => ($item['exclusive_group'] ?? null) !== null);

        $missingRequired = 0;
        if ($showCheckboxes) {
            $satisfiedGroups = [];
            foreach ($planItems as $planItem) {
                if (($planItem['exclusive_group'] ?? null) !== null && in_array($planItem['key'], $selectedOptions, true)) {
                    $satisfiedGroups[$planItem['exclusive_group']] = true;
                }
            }
            foreach ($planItems as $planItem) {
                if (! ($planItem['required'] ?? false)) {
                    continue;
                }
                $group = $planItem['exclusive_group'] ?? null;
                if ($group !== null) {
                    if (! isset($satisfiedGroups[$group])) {
                        $missingRequired++;
                        $satisfiedGroups[$group] = true;
                    }
                    continue;
                }
                if (! in_array($planItem['key'], $selectedOptions, true)) {
                    $missingRequired++;
                }
            }
        }
    @endphp

    <div
        class="fixed inset-0 z-50 flex items-center justify-center overflow-y-auto bg-slate-950/70 p-4 backdrop-blur-xs"
        role="dialog"
        aria-modal="true"
        aria-labelledby="confirm-modal-title"
    >
        <div class="my-auto w-full {{ $planItems !== [] ? 'max-w-xl' : 'max-w-md' }} overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-2xl dark:border-slate-700 dark:bg-slate-900">
            <div class="h-1 w-full bg-gradient-to-r from-orange-500 via-amber-400 to-rose-500"></div>
            <div class="p-6">
                <div class="flex items-start justify-between gap-3">
                    <div>
                        <h2 id="confirm-modal-title" class="text-lg font-bold text-slate-900 dark:text-white">{{ $title }}</h2>
                        <p class="mt-1.5 text-sm leading-6 text-slate-600 dark:text-slate-300">{{ $message }}</p>
                    </div>
                    <button
                        type="button"
                        wire:click="{{ $cancelAction }}"
                        aria-label="Tutup modal"
                        class="rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-100 hover:text-slate-700 dark:hover:bg-slate-800 dark:hover:text-slate-200"
                    >
                        &#10005;
                    </button>
                </div>

                @if ($modalError)
                    <div role="alert" class="mt-4 rounded-xl border border-rose-200 bg-rose-50 px-4 py-3 text-xs font-medium text-rose-800 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-200">
                        {{ $modalError }}
                    </div>
                @endif

                @if ($showCheckboxes)
                    <div class="mt-4 rounded-xl border border-slate-200 bg-slate-50/80 p-4 dark:border-slate-700/80 dark:bg-slate-950/60">
                        <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
                            <div>
                                <p class="text-xs font-bold uppercase tracking-wider text-slate-700 dark:text-slate-200">
                                    Pilih data terkait yang ikut diproses
                                </p>
                                <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">
                                    Hanya data yang Anda centang yang akan diproses saat menghapus.
                                </p>
                            </div>
                            @if ($canCascade && ! $hasExclusiveGroup && count($planItems) > 1)
                                <div class="flex items-center gap-2 text-[11px]">
                                    <button type="button" wire:click="selectAllDeleteOptions" class="font-semibold text-sky-700 hover:underline dark:text-cyan-400">
                                        Centang semua
                                    </button>
                                    <span class="text-slate-300 dark:text-slate-600">|</span>
                                    <button type="button" wire:click="clearDeleteOptions" class="font-semibold text-slate-500 hover:underline dark:text-slate-400">
                                        Kosongkan
                                    </button>
                                </div>
                            @endif
                        </div>

                        <div class="max-h-72 space-y-2 overflow-y-auto pr-1">
                            @foreach ($planItems as $item)
                                @php
                                    $toneClass = match ($item['tone'] ?? 'neutral') {
                                        'safe' => 'border-emerald-200 bg-emerald-50/70 dark:border-emerald-500/30 dark:bg-emerald-500/10',
                                        'danger' => 'border-rose-200 bg-rose-50/70 dark:border-rose-500/30 dark:bg-rose-500/10',
                                        'warning' => 'border-amber-200 bg-amber-50/70 dark:border-amber-500/30 dark:bg-amber-500/10',
                                        default => 'border-slate-200 bg-white dark:border-slate-700 dark:bg-slate-900',
                                    };
                                    $badgeClass = match ($item['tone'] ?? 'neutral') {
                                        'safe' => 'bg-emerald-100 text-emerald-800 dark:bg-emerald-500/25 dark:text-emerald-200',
                                        'danger' => 'bg-rose-100 text-rose-800 dark:bg-rose-500/25 dark:text-rose-200',
                                        'warning' => 'bg-amber-100 text-amber-800 dark:bg-amber-500/25 dark:text-amber-200',
                                        default => 'bg-slate-100 text-slate-700 dark:bg-slate-700 dark:text-slate-200',
                                    };
                                    $isChild = ($item['parent_key'] ?? null) !== null;
                                    $checkboxId = 'delete-opt-'.$item['key'];
                                @endphp
                                <label
                                    for="{{ $checkboxId }}"
                                    wire:key="delete-plan-item-{{ $item['key'] }}"
                                    class="flex cursor-pointer items-start gap-3 rounded-xl border p-3 transition hover:brightness-95 dark:hover:brightness-110 {{ $toneClass }} {{ $isChild ? 'ml-6' : '' }}"
                                >
                                    <input
                                        id="{{ $checkboxId }}"
                                        type="checkbox"
                                        value="{{ $item['key'] }}"
                                        wire:model.live="deleteOptions"
                                        class="mt-0.5 h-4 w-4 shrink-0 rounded border-slate-300 text-orange-600 focus:ring-orange-500"
                                    >
                                    <span class="min-w-0 flex-1">
                                        <span class="flex flex-wrap items-center justify-between gap-2">
                                            <span class="text-xs font-bold text-slate-900 dark:text-white">
                                                {{ $item['label'] }}
                                                @if ($item['required'] ?? false)
                                                    <span class="ml-1 text-[10px] font-semibold uppercase text-rose-600 dark:text-rose-300">Wajib</span>
                                                @else
                                                    <span class="ml-1 text-[10px] font-medium uppercase text-slate-500 dark:text-slate-400">Opsional</span>
                                                @endif
                                            </span>
                                            <span class="rounded-full px-2 py-0.5 font-mono text-[11px] font-bold {{ $badgeClass }}">
                                                {{ number_format($item['count']) }}
                                            </span>
                                        </span>
                                        <span class="mt-0.5 block text-[11px] leading-4 text-slate-600 dark:text-slate-300">
                                            {{ $item['description'] }}
                                        </span>
                                    </span>
                                </label>
                            @endforeach
                        </div>

                        <div class="mt-3 flex flex-wrap items-center justify-between gap-2 border-t border-slate-200/80 pt-2.5 text-[11px] dark:border-slate-700/80">
                            <span wire:loading.delay wire:target="deleteOptions,selectAllDeleteOptions,clearDeleteOptions" class="font-medium text-sky-700 dark:text-cyan-400">
                                Menghitung ulang relasi...
                            </span>
                            @if ($missingRequired > 0)
                                <span class="font-semibold text-amber-700 dark:text-amber-300">
                                    {{ $missingRequired }} pilihan wajib belum dicentang.
                                </span>
                            @else
                                <span class="font-semibold text-emerald-700 dark:text-emerald-300">
                                    Siap dihapus sesuai pilihan di atas.
                                </span>
                            @endif
                        </div>
                    </div>
                @elseif ($planItems !== [] && ! $canCascade)
                    <div role="alert" class="mt-4 rounded-xl border border-amber-200 bg-amber-50 p-4 text-xs text-amber-900 dark:border-amber-500/40 dark:bg-amber-500/10 dark:text-amber-200">
                        <p class="font-bold">Data masih memiliki relasi aktif:</p>
                        <ul class="mt-2 list-disc space-y-1 pl-4">
                            @foreach ($planItems as $item)
                                <li>{{ $item['label'] }}: <strong class="font-mono">{{ number_format($item['count']) }}</strong></li>
                            @endforeach
                        </ul>
                        <p class="mt-2 font-medium">Penghapusan beserta data terkait hanya dapat dilakukan oleh Admin.</p>
                    </div>
                @endif

                <div class="mt-6 flex flex-col-reverse gap-2.5 sm:flex-row sm:justify-end">
                    <button
                        type="button"
                        wire:click="{{ $cancelAction }}"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-800 dark:text-slate-200 dark:hover:bg-slate-700"
                    >
                        Batal
                    </button>
                    <button
                        type="button"
                        wire:click="{{ $confirmAction }}"
                        wire:loading.attr="disabled"
                        class="inline-flex min-h-10 items-center justify-center rounded-xl bg-gradient-to-r from-orange-600 to-rose-600 px-4 py-2 text-sm font-semibold text-white shadow-md hover:from-orange-500 hover:to-rose-500 disabled:opacity-60"
                    >
                        {{ $confirmLabel }}
                    </button>
                </div>
            </div>
        </div>
    </div>
@endif
