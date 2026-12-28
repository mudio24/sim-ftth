<section class="space-y-6">
    <x-page-header
        eyebrow="Detail ODP"
        :title="$odp->name"
        :description="'Kode ODP: '.$odp->code"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'ODP', 'url' => route('odps.index')],
            ['label' => $odp->name],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('odps.ports', $odp) }}" class="inline-flex min-h-10 items-center rounded-xl bg-sky-700 px-4 py-2 text-sm font-semibold text-white hover:bg-sky-800">
                Manajemen port ({{ $capacity['available_ports'] }}/{{ $capacity['total_ports'] }})
            </a>
            @can('odps.edit')
                <a href="{{ route('odps.edit', $odp) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
            @endcan
            @can('odps.delete')
                <button type="button" wire:click="confirmDelete" class="inline-flex min-h-10 items-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">Hapus</button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Capacity Summary Cards --}}
    <div class="grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-medium text-slate-500">Klasifikasi</p>
            <p class="mt-1.5 text-base font-bold text-slate-900">{{ $capacity['label'] }}</p>
            <p class="text-xs text-slate-500">Status ODP: {{ $odp->status->value }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-4 shadow-xs">
            <p class="text-xs font-medium text-slate-500">Total port</p>
            <p class="mt-1.5 text-2xl font-bold text-slate-900">{{ $capacity['total_ports'] }}</p>
        </article>
        <article class="rounded-2xl border border-emerald-200 bg-emerald-50/60 p-4">
            <p class="text-xs font-semibold text-emerald-800">Tersedia</p>
            <p class="mt-1.5 text-2xl font-bold text-emerald-950">{{ $capacity['available_ports'] }}</p>
        </article>
        <article class="rounded-2xl border border-sky-200 bg-sky-50/60 p-4">
            <p class="text-xs font-semibold text-sky-800">Terpakai</p>
            <p class="mt-1.5 text-2xl font-bold text-sky-950">{{ $capacity['occupied_ports'] }}</p>
        </article>
        <article class="rounded-2xl border border-amber-200 bg-amber-50/60 p-4">
            <p class="text-xs font-semibold text-amber-800">Cadangan</p>
            <p class="mt-1.5 text-2xl font-bold text-amber-950">{{ $capacity['reserved_ports'] }}</p>
        </article>
        <article class="rounded-2xl border border-rose-200 bg-rose-50/60 p-4">
            <p class="text-xs font-semibold text-rose-800">Rusak</p>
            <p class="mt-1.5 text-2xl font-bold text-rose-950">{{ $capacity['damaged_ports'] }}</p>
        </article>
    </div>

    {{-- Hierarchy & Location Details --}}
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
        <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
            <div class="bg-white p-5">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">PON &amp; ODC Induk</dt>
                <dd class="mt-2 font-semibold text-slate-900">
                    @if ($odp->pon)
                        <a href="{{ route('pons.show', $odp->pon) }}" class="text-sky-700 hover:text-sky-900">PON {{ $odp->pon->pon_number }}</a>
                        @if ($odp->pon->label) <span class="text-xs font-normal text-slate-500">({{ $odp->pon->label }})</span> @endif
                    @else
                        —
                    @endif
                </dd>
                <dd class="mt-1 text-xs text-slate-600">
                    ODC:
                    @if ($odp->odc)
                        <a href="{{ route('odcs.show', $odp->odc) }}" class="font-semibold text-amber-700 hover:underline dark:text-amber-300">{{ $odp->odc->name }} ({{ $odp->odc->code }})</a>
                    @else
                        <span class="text-slate-400">Langsung dari PON</span>
                    @endif
                </dd>
            </div>
            <div class="bg-white p-5">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">POP, OLT &amp; Wilayah</dt>
                <dd class="mt-2 font-semibold text-slate-900">
                    @if ($odp->pon?->olt)
                        <a href="{{ route('olts.show', $odp->pon->olt) }}" class="text-sky-700 hover:text-sky-900">{{ $odp->pon->olt->name }}</a>
                    @else
                        —
                    @endif
                </dd>
                <dd class="mt-0.5 space-y-0.5 text-xs text-slate-500">
                    @if ($odp->pon?->olt?->pop)
                        <p>POP: <a href="{{ route('pops.show', $odp->pon->olt->pop) }}" class="font-medium text-sky-700 hover:underline">{{ $odp->pon->olt->pop->name }}</a></p>
                    @endif
                    @if ($odp->pon?->olt?->area)
                        <p>Wilayah: <a href="{{ route('areas.show', $odp->pon->olt->area) }}" class="hover:text-sky-700">{{ $odp->pon->olt->area->name }}</a>@if ($odp->village) &middot; Desa {{ $odp->village->name }}@endif</p>
                    @endif
                </dd>
            </div>
            <div class="bg-white p-5 sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alamat &amp; Patokan Lokasi</dt>
                <dd class="mt-2 text-sm text-slate-800">{{ $odp->address ?: 'Alamat belum dicatat.' }}</dd>
                @if ($odp->location_hint)
                    <dd class="mt-1 text-xs text-slate-500">Patokan: {{ $odp->location_hint }}</dd>
                @endif
            </div>
            <div class="bg-white p-5 sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Splitter Tambahan &amp; Redaman Optik</dt>
                <dd class="mt-2 flex flex-wrap items-center gap-2 text-sm">
                    @if ($odp->has_additional_splitter)
                        <span class="noc-box-amber inline-flex items-center rounded-full px-3 py-0.5 font-mono text-xs font-bold">
                            Memakai Splitter Tambahan {{ $odp->additional_splitter_ratio ? '('.$odp->additional_splitter_ratio.')' : '' }}
                        </span>
                    @else
                        <span class="inline-flex items-center rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600 dark:bg-slate-800 dark:text-slate-400">
                            Tanpa splitter tambahan
                        </span>
                    @endif
                    @if ($odp->pon?->sfp_type || $odp->pon?->sfp_tx_power_dbm !== null)
                        <span class="text-xs text-slate-600 dark:text-slate-300">
                            SFP PON: <strong>{{ $odp->pon->sfp_type ?: '—' }}</strong>
                            ({{ $odp->pon->sfp_tx_power_dbm !== null ? $odp->pon->sfp_tx_power_dbm.' dBm' : 'TX belum diisi' }})
                        </span>
                    @endif
                </dd>
                @if ($odp->additional_splitter_notes)
                    <dd class="mt-1.5 text-xs text-amber-800 dark:text-amber-300">{{ $odp->additional_splitter_notes }}</dd>
                @endif
                <dd class="mt-2.5 flex flex-wrap items-center gap-3 text-xs text-slate-700 dark:text-slate-300">
                    <span class="inline-flex items-center gap-1.5 font-semibold">IN ODP: <x-optical-badge :value="$odp->in_power_dbm" label="IN ODP" /></span>
                    <span class="inline-flex items-center gap-1.5 font-semibold">OUT ODP: <x-optical-badge :value="$odp->out_power_dbm" label="OUT ODP" /></span>
                </dd>
            </div>
            <div class="bg-white p-5 sm:col-span-2">
                <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi &amp; Pemakaian</dt>
                <dd class="mt-2 text-sm text-slate-700">{{ $odp->description ?: 'Tidak ada deskripsi.' }}</dd>
                <dd class="mt-2 text-xs text-slate-500">Persentase penggunaan: <strong>{{ $capacity['utilization_percentage'] }}%</strong></dd>
            </div>
        </dl>

        {{-- GPS & Map --}}
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Lokasi GPS ODP</h2>
                    @if ($odp->latitude !== null && $odp->longitude !== null)
                        <p class="mt-0.5 font-mono text-xs text-slate-500">{{ $odp->latitude }}, {{ $odp->longitude }}</p>
                    @endif
                </div>
                @if ($odp->latitude !== null && $odp->longitude !== null)
                    <a
                        href="https://www.google.com/maps?q={{ $odp->latitude }},{{ $odp->longitude }}"
                        target="_blank"
                        rel="noopener noreferrer"
                        class="inline-flex min-h-9 items-center rounded-xl border border-sky-200 bg-sky-50 px-3 py-1.5 text-xs font-semibold text-sky-800 hover:bg-sky-100"
                    >
                        Buka navigasi peta &nearr;
                    </a>
                @endif
            </div>

            @if ($odp->latitude !== null && $odp->longitude !== null)
                <div class="mt-4" wire:ignore>
                    <div
                        data-odp-detail-map
                        data-lat="{{ $odp->latitude }}"
                        data-lng="{{ $odp->longitude }}"
                        data-code="{{ $odp->code }}"
                        data-name="{{ $odp->name }}"
                        class="h-64 w-full overflow-hidden rounded-xl border border-slate-200 bg-slate-100"
                    ></div>
                </div>
            @else
                <div class="mt-4 flex flex-col items-center justify-center rounded-xl border border-dashed border-slate-300 bg-slate-50 px-4 py-8 text-center">
                    <p class="text-sm font-semibold text-slate-700">Lokasi GPS belum ditentukan</p>
                    <p class="mt-1 text-xs text-slate-500">Koordinat latitude dan longitude belum tercatat di database.</p>
                </div>
            @endif
        </article>
    </div>

    {{-- Status Actions for Admin/Operator --}}
    @can('odps.edit')
        <div class="flex flex-wrap items-center gap-2 rounded-2xl border border-slate-200 bg-white px-5 py-4 shadow-xs">
            <span class="mr-2 text-xs font-semibold uppercase tracking-wider text-slate-500">Ubah status ODP:</span>
            @foreach (\App\Enums\OdpStatus::cases() as $statusOption)
                <button
                    type="button"
                    wire:click="setStatus('{{ $statusOption->value }}')"
                    @class([
                        'rounded-xl px-3.5 py-1.5 text-xs font-semibold capitalize transition',
                        'bg-sky-700 text-white' => $odp->status === $statusOption,
                        'border border-slate-200 bg-white text-slate-700 hover:bg-slate-50' => $odp->status !== $statusOption,
                    ])
                >
                    {{ $statusOption->value }}
                </button>
            @endforeach
        </div>
    @endcan

    {{-- Notes & Photos Grid --}}
    <div class="grid grid-cols-1 items-start gap-6 lg:grid-cols-2">
        {{-- ODP Notes --}}
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Catatan kondisi ODP</h2>
            <p class="mt-0.5 text-xs text-slate-500">Riwayat catatan teknis dari lapangan dan operasional.</p>

            @if ($canAddNote)
                <form wire:submit="addNote" class="mt-4 space-y-2.5">
                    <label for="odp-note-body" class="sr-only">Tambah catatan</label>
                    <textarea id="odp-note-body" rows="2" wire:model="noteBody" placeholder="Tulis catatan kondisi ODP..." class="block w-full rounded-xl border border-slate-300 px-3.5 py-2 text-sm focus:border-sky-600 focus:outline-none focus:ring-2 focus:ring-sky-100"></textarea>
                    @error('noteBody') <p class="text-xs text-rose-700">{{ $message }}</p> @enderror
                    <div class="flex justify-end">
                        <button type="submit" wire:loading.attr="disabled" class="rounded-xl bg-sky-700 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-800">Tambah catatan</button>
                    </div>
                </form>
            @endif

            <div class="mt-5 space-y-3">
                @forelse ($odp->notes as $note)
                    <div wire:key="note-{{ $note->id }}" class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <div class="flex items-center justify-between gap-2 text-xs text-slate-500">
                            <span class="font-semibold text-slate-800">{{ $note->user?->name ?? 'Pengguna' }}</span>
                            <span>{{ $note->created_at?->format('d M Y H:i') }}</span>
                        </div>
                        @if ($editingNoteId === $note->id)
                            <form wire:submit="saveEditedNote" class="mt-2 space-y-2">
                                <textarea rows="2" wire:model="editingNoteBody" class="block w-full rounded-xl border border-slate-300 bg-white px-3 py-2 text-sm"></textarea>
                                @error('editingNoteBody') <p class="text-xs text-rose-700">{{ $message }}</p> @enderror
                                <div class="flex justify-end gap-2">
                                    <button type="button" wire:click="cancelEditNote" class="rounded-lg border border-slate-300 bg-white px-3 py-1 text-xs font-semibold text-slate-700">Batal</button>
                                    <button type="submit" class="rounded-lg bg-sky-700 px-3 py-1 text-xs font-semibold text-white">Simpan</button>
                                </div>
                            </form>
                        @else
                            <p class="mt-2 text-sm leading-6 text-slate-700">{{ $note->body }}</p>
                            @can('update', $note)
                                <div class="mt-2 text-right">
                                    <button type="button" wire:click="startEditNote({{ $note->id }})" class="text-xs font-semibold text-sky-700 hover:text-sky-900">Edit catatan</button>
                                </div>
                            @endcan
                        @endif
                    </div>
                @empty
                    <p class="py-3 text-center text-sm text-slate-500">Belum ada catatan pada ODP ini.</p>
                @endforelse
            </div>
        </article>

        {{-- ODP Photos --}}
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <h2 class="text-base font-semibold text-slate-900">Galeri foto ODP</h2>
            <p class="mt-0.5 text-xs text-slate-500">Dokumentasi kondisi fisik (JPG, PNG, WEBP maksimal 5 MB).</p>

            @if ($canUploadPhoto)
                <form wire:submit="uploadPhoto" class="mt-4 space-y-3 rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                    <div>
                        <label for="odp-photo-file" class="block text-xs font-medium text-slate-700">Pilih foto</label>
                        <input id="odp-photo-file" type="file" wire:model="photo" accept="image/jpeg,image/png,image/webp" class="mt-1 block w-full text-xs text-slate-600 file:mr-3 file:rounded-lg file:border-0 file:bg-sky-700 file:px-3 file:py-2 file:text-xs file:font-semibold file:text-white hover:file:bg-sky-800">
                        @error('photo') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="odp-photo-caption" class="block text-xs font-medium text-slate-700">Caption (opsional)</label>
                        <input id="odp-photo-caption" type="text" wire:model="photoCaption" placeholder="Keterangan foto..." class="mt-1 block min-h-9 w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-sm">
                        @error('photoCaption') <p class="mt-1 text-xs text-rose-700">{{ $message }}</p> @enderror
                    </div>
                    <div class="flex items-center justify-between">
                        <span wire:loading wire:target="photo" class="text-xs text-sky-700">Mengunggah preview...</span>
                        <button type="submit" wire:loading.attr="disabled" class="ml-auto rounded-xl bg-sky-700 px-4 py-2 text-xs font-semibold text-white hover:bg-sky-800">Upload foto</button>
                    </div>
                </form>
            @endif

            <div class="mt-5 grid grid-cols-1 gap-4 sm:grid-cols-2">
                @forelse ($odp->photos as $item)
                    <div wire:key="photo-{{ $item->id }}" class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                        <a href="{{ route('odps.photos.show', [$odp, $item]) }}" target="_blank" rel="noopener noreferrer">
                            <img src="{{ route('odps.photos.show', [$odp, $item]) }}" alt="{{ $item->caption ?: $odp->name }}" class="h-40 w-full object-cover">
                        </a>
                        <div class="p-3">
                            <p class="text-xs font-medium text-slate-800">{{ $item->caption ?: $item->original_name }}</p>
                            <p class="mt-0.5 text-[11px] text-slate-500">{{ $item->uploadedBy?->name ?? 'Pengguna' }} &middot; {{ $item->created_at?->format('d M Y H:i') }}</p>
                            @can('delete', $item)
                                <button type="button" wire:click="deletePhoto({{ $item->id }})" class="mt-2 text-xs font-semibold text-rose-700 hover:text-rose-900">Hapus foto</button>
                            @endcan
                        </div>
                    </div>
                @empty
                    <p class="col-span-full py-3 text-center text-sm text-slate-500">Belum ada foto dokumentasi ODP.</p>
                @endforelse
            </div>
        </article>
    </div>

    {{-- Optical Power History --}}
    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="border-b border-slate-200 px-6 py-4">
            <h2 class="text-base font-semibold text-slate-900">Riwayat Redaman Optik ODP &amp; Pelanggan</h2>
            <p class="mt-0.5 text-xs text-slate-500">Jejak redaman mulai dari Out SFP OLT → In ODP → Out ODP → RX Pelanggan.</p>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-xs">
                <thead class="bg-slate-50 uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">Pelanggan</th>
                        <th class="px-5 py-3 font-semibold">SFP / Out OLT</th>
                        <th class="px-5 py-3 font-semibold">IN ODP</th>
                        <th class="px-5 py-3 font-semibold">OUT ODP</th>
                        <th class="px-5 py-3 font-semibold">RX Pelanggan</th>
                        <th class="px-5 py-3 font-semibold">Total Loss</th>
                        @can('odps.edit')
                            <th class="px-5 py-3 text-right font-semibold">Aksi</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($odp->opticalPowerHistories as $optical)
                        <tr wire:key="odp-optical-{{ $optical->id }}">
                            <td class="whitespace-nowrap px-5 py-3 text-slate-600">{{ $optical->measured_at?->format('d M Y H:i') ?? '—' }}</td>
                            <td class="px-5 py-3 font-medium text-slate-900">
                                @if ($optical->customer)
                                    <a href="{{ route('customers.show', $optical->customer) }}" wire:navigate class="hover:text-sky-700 hover:underline">{{ $optical->customer->name }}</a>
                                @else
                                    Level ODP
                                @endif
                            </td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-700">{{ $optical->sfp_type ?: '—' }} {{ $optical->olt_tx_dbm !== null ? '('.$optical->olt_tx_dbm.' dBm)' : '' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-700">{{ $optical->odp_in_dbm !== null ? $optical->odp_in_dbm.' dBm' : '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-700">{{ $optical->odp_out_dbm !== null ? $optical->odp_out_dbm.' dBm' : '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono font-semibold text-slate-900">{{ $optical->customer_rx_dbm !== null ? $optical->customer_rx_dbm.' dBm' : '—' }}</td>
                            <td class="whitespace-nowrap px-5 py-3 font-mono text-slate-600">{{ $optical->total_loss_db !== null ? $optical->total_loss_db.' dB' : '—' }}</td>
                            @can('odps.edit')
                                <td class="whitespace-nowrap px-5 py-3 text-right">
                                    <button
                                        type="button"
                                        @click="$dispatch('open-optical-power-modal', { customerId: {{ $optical->customer_id ?? 'null' }}, odpId: {{ $odp->id }} })"
                                        class="inline-flex min-h-8 items-center rounded-lg border border-slate-200 bg-white px-2.5 py-1 text-xs font-semibold text-sky-700 hover:border-sky-300 hover:bg-sky-50"
                                    >
                                        Perbarui
                                    </button>
                                </td>
                            @endcan
                        </tr>
                    @empty
                        <tr>
                            <td colspan="{{ auth()->user()?->can('odps.edit') ? 8 : 7 }}" class="px-5 py-6 text-center text-sm text-slate-500">Belum ada catatan riwayat redaman optik pada ODP ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </article>

    <x-confirm-modal
        :open="$confirmingDelete"
        title="Hapus ODP"
        :message="'Yakin ingin menghapus ODP '.$odp->name.'?'"
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />

    @can('odps.edit')
        <livewire:components.optical-power-modal :odp-id="$odp->id" :key="'optical-modal-odp-'.$odp->id" />
    @endcan
</section>
