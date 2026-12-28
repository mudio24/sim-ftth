<section class="space-y-6">
    <x-page-header
        eyebrow="Detail OLT"
        :title="$olt->name"
        :description="'Kode OLT: '.$olt->code"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'OLT', 'url' => route('olts.index')],
            ['label' => $olt->name],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('olts.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Daftar OLT</a>
            @can('olts.edit')
                <a href="{{ route('olts.edit', $olt) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
                <button type="button" wire:click="toggleStatus" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">
                    {{ $olt->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                </button>
            @endcan
            @can('olts.delete')
                <button type="button" wire:click="confirmDelete" class="inline-flex min-h-10 items-center rounded-xl bg-rose-700 px-4 py-2 text-sm font-semibold text-white hover:bg-rose-800">Hapus</button>
            @endcan
        </x-slot:actions>
    </x-page-header>

    @if ($errorMessage)
        <div role="alert" class="rounded-2xl border border-rose-200 bg-rose-50 px-5 py-4 text-sm font-medium text-rose-800">
            {{ $errorMessage }}
        </div>
    @endif

    {{-- Summary Counters --}}
    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Jumlah PON</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $olt->pons_count }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">ODP terhubung</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $olt->odps_count }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Pelanggan terhubung</p>
            <p class="mt-2 text-2xl font-bold text-slate-900">{{ $connectedCustomersCount }}</p>
        </article>
        <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-xs">
            <p class="text-xs font-semibold uppercase tracking-wider text-slate-500">Status</p>
            <div class="mt-2"><x-status-badge :active="$olt->is_active" /></div>
        </article>
    </div>

    {{-- OLT Details --}}
    <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Identitas OLT</dt>
            <dd class="mt-2 font-semibold text-slate-900">{{ $olt->name }}</dd>
            <dd class="mt-0.5 font-mono text-xs text-slate-500">{{ $olt->code }}</dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Wilayah &amp; POP</dt>
            <dd class="mt-2 font-semibold text-slate-900">
                @if ($olt->area)
                    <a href="{{ route('areas.show', $olt->area) }}" class="text-sky-700 hover:text-sky-900">{{ $olt->area->name }} ({{ $olt->area->code }})</a>
                @else
                    —
                @endif
            </dd>
            <dd class="mt-1 text-xs text-slate-600">
                POP:
                @if ($olt->pop)
                    <a href="{{ route('pops.show', $olt->pop) }}" class="font-semibold text-sky-700 hover:underline">{{ $olt->pop->name }} ({{ $olt->pop->code }})</a>
                @else
                    <span class="text-slate-400">Belum ditautkan</span>
                @endif
            </dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Informasi perangkat</dt>
            <dd class="mt-2 text-sm text-slate-800">Merek: <span class="font-semibold">{{ $olt->brand ?: '—' }}</span></dd>
            <dd class="mt-1 text-sm text-slate-800">Model: <span class="font-semibold">{{ $olt->model ?: '—' }}</span></dd>
            <dd class="mt-1 text-sm text-slate-800">IP Address: <span class="font-mono font-semibold">{{ $olt->ip_address ?: '—' }}</span></dd>
        </div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Alamat &amp; koordinat</dt>
            <dd class="mt-2 text-sm text-slate-800">{{ $olt->address ?: 'Alamat belum dicatat.' }}</dd>
            <dd class="mt-1 font-mono text-xs text-slate-500">
                @if ($olt->latitude !== null && $olt->longitude !== null)
                    GPS: {{ $olt->latitude }}, {{ $olt->longitude }}
                @else
                    Koordinat GPS belum tersedia
                @endif
            </dd>
        </div>
        <div class="bg-white p-5 sm:col-span-2">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Deskripsi</dt>
            <dd class="mt-2 text-sm leading-6 text-slate-700">{{ $olt->description ?: 'Tidak ada deskripsi.' }}</dd>
        </div>
    </dl>

    {{-- Related PONs --}}
    <article class="overflow-hidden rounded-2xl border border-slate-200 bg-white shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-200 px-6 py-4">
            <div>
                <h2 class="text-base font-semibold text-slate-900">Daftar PON pada OLT ini</h2>
                <p class="mt-0.5 text-sm text-slate-500">Port PON yang terhubung ke {{ $olt->name }}.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @can('customers.create')
                    <button
                        type="button"
                        @click="$dispatch('open-quick-add-customer')"
                        class="noc-box-blue inline-flex min-h-9 items-center rounded-xl px-3.5 py-2 text-xs font-bold transition hover:brightness-110"
                    >
                        + Tambah Pelanggan
                    </button>
                @endcan
                @can('pons.create')
                    <a href="{{ route('pons.create', ['olt_id' => $olt->id]) }}" wire:navigate class="inline-flex min-h-9 items-center rounded-xl bg-sky-700 px-3.5 py-2 text-xs font-semibold text-white hover:bg-sky-800">
                        + Tambah PON
                    </a>
                @endcan
            </div>
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wide text-slate-500">
                    <tr>
                        <th class="px-6 py-3 font-semibold">Nomor PON</th>
                        <th class="px-6 py-3 font-semibold">Nama / Label</th>
                        <th class="px-6 py-3 font-semibold">Jumlah ODP</th>
                        <th class="px-6 py-3 font-semibold">Status</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($pons as $pon)
                        <tr>
                            <td class="whitespace-nowrap px-6 py-3.5">
                                <a href="{{ route('pons.show', $pon) }}" class="font-semibold text-sky-700 hover:text-sky-900">PON {{ $pon->pon_number }}</a>
                            </td>
                            <td class="px-6 py-3.5 text-slate-700">{{ $pon->label ?: '—' }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5 font-semibold text-slate-800">{{ $pon->odps_count }}</td>
                            <td class="whitespace-nowrap px-6 py-3.5"><x-status-badge :active="$pon->is_active" /></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-6 py-10 text-center text-sm text-slate-500">Belum ada PON terdaftar pada OLT ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($pons->hasPages())
            <div class="border-t border-slate-200 px-6 py-4">{{ $pons->links() }}</div>
        @endif
    </article>

    <x-confirm-modal
        :open="$confirmingDelete"
        title="Hapus OLT"
        :message="'Yakin ingin menghapus OLT '.$olt->name.'?'"
        :deletePlan="$deletePlan"
        :selectedOptions="$deleteOptions"
        :modalError="$deleteModalError"
    />

    @can('customers.create')
        <livewire:components.quick-add-customer-modal :olt-id="$olt->id" :key="'quick-add-olt-'.$olt->id" />
    @endcan
</section>
