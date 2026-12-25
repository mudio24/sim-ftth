<section class="space-y-6" x-data="{ tab: @entangle('activeSection') }">
    <x-page-header
        eyebrow="Administrasi Sistem · Konfigurasi NOC"
        title="Pengaturan Sistem"
        description="Sesuaikan identitas aplikasi &amp; logo kustom, ambang batas alarm NOC, default input perangkat, konfigurasi peta GIS, serta pemeliharaan sistem."
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Pengaturan Sistem'],
        ]"
    />

    @if ($errors->any())
        <div role="alert" class="rounded-2xl border border-rose-300 bg-rose-50 px-5 py-4 text-sm text-rose-800 dark:border-rose-500/40 dark:bg-rose-500/15 dark:text-rose-200">
            <p class="font-bold">Periksa kembali input pengaturan:</p>
            <ul class="mt-1.5 list-inside list-disc space-y-0.5 text-xs">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        {{-- Section Tabs --}}
        <div class="noc-card p-2">
            <div class="grid grid-cols-2 gap-1.5 sm:grid-cols-3 lg:grid-cols-5" role="tablist" aria-label="Kategori pengaturan">
                @foreach ([
                    'branding' => ['label' => 'Logo & Identitas', 'hint' => 'Brand NOC & zona waktu'],
                    'thresholds' => ['label' => 'Batas & Alarm NOC', 'hint' => 'Kapasitas ODP & redaman RX'],
                    'defaults' => ['label' => 'Default Input', 'hint' => 'Port ODP, SFP & dashboard'],
                    'map' => ['label' => 'Peta Jaringan', 'hint' => 'Titik tengah & basemap'],
                    'maintenance' => ['label' => 'Pemeliharaan', 'hint' => 'Retensi backup & cache'],
                ] as $tabKey => $tabMeta)
                    <button
                        type="button"
                        @click="tab = '{{ $tabKey }}'"
                        :class="tab === '{{ $tabKey }}'
                            ? 'noc-box-blue border-transparent'
                            : 'border-transparent bg-slate-50/80 text-slate-700 hover:bg-slate-100 dark:bg-slate-900/60 dark:text-slate-300 dark:hover:bg-slate-800/80'"
                        class="rounded-xl border px-3 py-2.5 text-left transition"
                    >
                        <span class="block text-xs font-bold">{{ $tabMeta['label'] }}</span>
                        <span
                            :class="tab === '{{ $tabKey }}' ? 'text-sky-100' : 'text-slate-500 dark:text-slate-400'"
                            class="mt-0.5 block truncate text-[10px]"
                        >
                            {{ $tabMeta['hint'] }}
                        </span>
                    </button>
                @endforeach
            </div>
        </div>

        {{-- TAB 1: Logo & Identitas --}}
        <div x-show="tab === 'branding'" x-cloak class="grid grid-cols-1 gap-6 xl:grid-cols-3">
            <article class="noc-card overflow-hidden xl:col-span-2">
                <div class="noc-stripe-blue h-1 w-full"></div>
                <div class="space-y-5 p-5 sm:p-6">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Logo Kustom &amp; Identitas Aplikasi</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Logo dan nama aplikasi ini otomatis diterapkan pada header sidebar, halaman login, judul tab browser, serta favicon.
                        </p>
                    </div>

                    {{-- Custom Logo Upload --}}
                    <div class="rounded-2xl border border-slate-200 bg-slate-50/70 p-4 dark:border-slate-700/80 dark:bg-slate-900/50">
                        <div class="flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-4">
                                <div class="flex h-16 w-16 shrink-0 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-white p-1.5 shadow-xs dark:border-slate-700 dark:bg-slate-950">
                                    @if ($logoPreviewUrl)
                                        <img src="{{ $logoPreviewUrl }}" alt="Preview logo aplikasi" class="h-full w-full object-contain">
                                    @else
                                        <div class="noc-box-blue flex h-full w-full items-center justify-center rounded-xl">
                                            <svg class="h-6 w-6" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                                <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7" />
                                                <circle cx="5" cy="12" r="2" fill="currentColor" />
                                            </svg>
                                        </div>
                                    @endif
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-900 dark:text-white">
                                        @if ($logoUpload)
                                            Preview Logo Baru (Belum Disimpan)
                                        @elseif ($hasCustomLogo)
                                            Logo Kustom Aktif
                                        @else
                                            Ikon Bawaan Sistem
                                        @endif
                                    </p>
                                    <p class="mt-0.5 text-xs text-slate-500 dark:text-slate-400">
                                        Format PNG, JPG, JPEG, atau WebP transparan (disarankan rasio 1:1, maks. 2 MB).
                                    </p>
                                </div>
                            </div>

                            @if ($hasCustomLogo)
                                <button
                                    type="button"
                                    wire:click="removeLogo"
                                    wire:loading.attr="disabled"
                                    class="inline-flex min-h-9 shrink-0 items-center justify-center rounded-xl border border-rose-300 bg-white px-3.5 py-2 text-xs font-semibold text-rose-700 hover:bg-rose-50 dark:border-rose-500/40 dark:bg-slate-900 dark:text-rose-300 dark:hover:bg-rose-950/40"
                                >
                                    Hapus Logo Kustom
                                </button>
                            @endif
                        </div>

                        <div class="mt-4">
                            <label for="logo-upload" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Unggah Logo Baru</label>
                            <input
                                id="logo-upload"
                                type="file"
                                wire:model="logoUpload"
                                accept="image/png,image/jpeg,image/webp"
                                class="mt-1.5 block w-full cursor-pointer rounded-xl border border-slate-300 bg-white px-3 py-2 text-xs text-slate-700 file:mr-3 file:rounded-lg file:border-0 file:bg-sky-700 file:px-3 file:py-1.5 file:text-xs file:font-semibold file:text-white hover:file:bg-sky-600 dark:border-slate-700 dark:bg-slate-950 dark:text-slate-300"
                            >
                            <div wire:loading wire:target="logoUpload" class="mt-1.5 text-xs font-medium text-sky-600 dark:text-sky-400">
                                Mengunggah &amp; memvalidasi gambar logo...
                            </div>
                            @error('logoUpload')
                                <p class="mt-1.5 text-xs font-medium text-rose-600 dark:text-rose-400">{{ $message }}</p>
                            @enderror
                        </div>
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="app-name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Aplikasi / Brand</label>
                            <input id="app-name" type="text" wire:model.live="appName" maxlength="60" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @error('appName') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="app-subtitle" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Subjudul NOC</label>
                            <input id="app-subtitle" type="text" wire:model.live="appSubtitle" maxlength="80" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @error('appSubtitle') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="company-name" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Nama Perusahaan / ISP</label>
                            <input id="company-name" type="text" wire:model.live="companyName" maxlength="100" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            @error('companyName') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="timezone-select" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Zona Waktu Operasional</label>
                            <select id="timezone-select" wire:model="timezone" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                                @foreach ($timezoneOptions as $tzValue => $tzLabel)
                                    <option value="{{ $tzValue }}">{{ $tzLabel }}</option>
                                @endforeach
                            </select>
                            @error('timezone') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>
                </div>
            </article>

            {{-- Live Branding Preview --}}
            <article class="noc-card overflow-hidden">
                <div class="noc-stripe-mixed h-1 w-full"></div>
                <div class="space-y-4 p-5">
                    <p class="text-xs font-bold uppercase tracking-wider text-slate-500 dark:text-slate-400">Pratinjau Tampilan Brand</p>

                    <div class="rounded-xl border border-slate-200 bg-white p-3.5 dark:border-slate-700 dark:bg-slate-950">
                        <p class="mb-2 text-[10px] font-semibold uppercase tracking-wider text-slate-400">Header Sidebar</p>
                        <div class="flex items-center gap-3">
                            @if ($logoPreviewUrl)
                                <div class="flex h-10 w-10 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-white p-1 dark:border-slate-700 dark:bg-slate-900">
                                    <img src="{{ $logoPreviewUrl }}" alt="Preview sidebar" class="h-full w-full object-contain">
                                </div>
                            @else
                                <div class="noc-box-blue flex h-10 w-10 shrink-0 items-center justify-center rounded-xl">
                                    <svg class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" aria-hidden="true">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M5 12h14M12 5l7 7-7 7" />
                                        <circle cx="5" cy="12" r="2" fill="currentColor" />
                                    </svg>
                                </div>
                            @endif
                            <div class="min-w-0">
                                <p class="truncate text-sm font-extrabold text-slate-900 dark:text-white">{{ trim($appName) ?: 'SIM FTTH' }}</p>
                                <p class="truncate text-[11px] font-medium text-sky-700 dark:text-cyan-400">{{ trim($appSubtitle) ?: 'NOC Command Center' }}</p>
                            </div>
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50 p-4 text-center dark:border-slate-700 dark:bg-slate-950/70">
                        <p class="mb-3 text-left text-[10px] font-semibold uppercase tracking-wider text-slate-400">Halaman Login</p>
                        @if ($logoPreviewUrl)
                            <div class="mx-auto flex h-14 w-14 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-white p-1.5 shadow-sm dark:border-slate-700 dark:bg-slate-900">
                                <img src="{{ $logoPreviewUrl }}" alt="Preview login" class="h-full w-full object-contain">
                            </div>
                        @else
                            <div class="noc-box-blue mx-auto flex h-14 w-14 items-center justify-center rounded-2xl text-lg font-extrabold">
                                {{ mb_strtoupper(mb_substr(trim($appName) ?: 'FT', 0, 2)) }}
                            </div>
                        @endif
                        <p class="mt-2.5 text-sm font-bold text-slate-900 dark:text-white">Masuk ke {{ trim($appName) ?: 'SIM FTTH' }}</p>
                        <p class="mt-0.5 text-[11px] text-slate-500 dark:text-slate-400">{{ trim($companyName) ?: 'ISP FTTH Operations' }}</p>
                    </div>
                </div>
            </article>
        </div>

        {{-- TAB 2: Batas Jaringan & Alarm NOC --}}
        <div x-show="tab === 'thresholds'" x-cloak class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <article class="noc-card overflow-hidden">
                <div class="noc-stripe-amber h-1 w-full"></div>
                <div class="space-y-4 p-5 sm:p-6">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Ambang Batas Kapasitas &amp; Redaman Optik</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Menentukan kapan ODP ditandai hampir penuh serta klasifikasi warna redaman RX ONU pelanggan (Optimal, Warning, Kritis).
                        </p>
                    </div>

                    <div>
                        <label for="odp-threshold" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Ambang ODP Hampir Penuh (%)</label>
                        <input id="odp-threshold" type="number" step="1" min="50" max="95" wire:model.live="odpNearFullThresholdPercent" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm">
                        <p class="mt-1 text-[11px] text-slate-500 dark:text-slate-400">ODP dengan pemakaian ≥ angka ini berstatus <strong>Hampir Penuh</strong> (kuning) di Dashboard &amp; Peta.</p>
                        @error('odpNearFullThresholdPercent') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2">
                        <div>
                            <label for="rx-optimal" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Batas RX Optimal (≥ dBm)</label>
                            <input id="rx-optimal" type="number" step="0.5" min="-35" max="-5" wire:model.live="rxOptimalMinDbm" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm">
                            @error('rxOptimalMinDbm') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label for="rx-critical" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Batas RX Kritis (&lt; dBm)</label>
                            <input id="rx-critical" type="number" step="0.5" min="-45" max="-10" wire:model.live="rxCriticalThresholdDbm" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm">
                            @error('rxCriticalThresholdDbm') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                        </div>
                    </div>

                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 text-xs dark:border-slate-700 dark:bg-slate-900/60">
                        <p class="font-semibold text-slate-700 dark:text-slate-300">Simulasi Klasifikasi Redaman:</p>
                        <div class="mt-2 flex flex-wrap gap-2 font-mono text-[11px]">
                            <span class="rounded-full border border-emerald-200 bg-emerald-50 px-2.5 py-0.5 font-semibold text-emerald-800 dark:border-emerald-500/30 dark:bg-emerald-500/15 dark:text-emerald-300">
                                Optimal: ≥ {{ $rxOptimalMinDbm }} dBm
                            </span>
                            <span class="rounded-full border border-amber-300 bg-amber-50 px-2.5 py-0.5 font-semibold text-amber-800 dark:border-amber-500/30 dark:bg-amber-500/15 dark:text-amber-300">
                                Warning: {{ $rxCriticalThresholdDbm }} s.d. {{ $rxOptimalMinDbm }} dBm
                            </span>
                            <span class="rounded-full border border-rose-200 bg-rose-50 px-2.5 py-0.5 font-semibold text-rose-800 dark:border-rose-500/30 dark:bg-rose-500/15 dark:text-rose-300">
                                Kritis: &lt; {{ $rxCriticalThresholdDbm }} dBm
                            </span>
                        </div>
                    </div>
                </div>
            </article>

            <article class="noc-card overflow-hidden">
                <div class="noc-stripe-blue h-1 w-full"></div>
                <div class="space-y-4 p-5 sm:p-6">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Sumber Peringatan Lonceng NOC</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Pilih kondisi jaringan apa saja yang dihitung pada ikon lonceng notifikasi di pojok kanan atas.
                        </p>
                    </div>

                    <div class="space-y-2.5">
                        @foreach ([
                            ['prop' => 'alertIncludeFullOdp', 'title' => 'ODP Penuh (0 port tersisa)', 'desc' => 'Tampilkan jumlah ODP yang seluruh portnya sudah terisi/rusak/cadangan.'],
                            ['prop' => 'alertIncludeNearFullOdp', 'title' => 'ODP Hampir Penuh', 'desc' => 'Tampilkan ODP yang melebihi ambang kapasitas hampir penuh.'],
                            ['prop' => 'alertIncludeDamagedPort', 'title' => 'Port ODP Berstatus Rusak', 'desc' => 'Tampilkan jumlah port fisik dengan status Damaged/Rusak.'],
                            ['prop' => 'alertIncludeCriticalRx', 'title' => 'Pelanggan Redaman Kritis', 'desc' => 'Tampilkan pelanggan dengan RX ONU di bawah ambang kritis.'],
                        ] as $item)
                            <label class="flex cursor-pointer items-start gap-3 rounded-xl border border-slate-200 bg-slate-50/70 p-3 transition hover:border-sky-300 dark:border-slate-700/80 dark:bg-slate-900/50 dark:hover:border-sky-500/50">
                                <input type="checkbox" wire:model="{{ $item['prop'] }}" class="mt-0.5 rounded border-slate-300 text-sky-600 focus:ring-sky-500">
                                <span>
                                    <span class="block text-xs font-bold text-slate-900 dark:text-white">{{ $item['title'] }}</span>
                                    <span class="mt-0.5 block text-[11px] text-slate-500 dark:text-slate-400">{{ $item['desc'] }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </div>
            </article>
        </div>

        {{-- TAB 3: Default Input & Dashboard --}}
        <div x-show="tab === 'defaults'" x-cloak class="noc-card overflow-hidden">
            <div class="noc-stripe-blue h-1 w-full"></div>
            <div class="space-y-5 p-5 sm:p-6">
                <div>
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Default Form &amp; Perilaku Dashboard</h2>
                    <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                        Nilai bawaan yang otomatis terisi saat membuat data ODP, PON, atau pelanggan baru, serta perilaku auto-refresh dashboard.
                    </p>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                    <div>
                        <label for="default-odp-cap" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Kapasitas Port Default ODP Baru</label>
                        <input id="default-odp-cap" type="number" min="1" max="128" wire:model="defaultOdpPortCapacity" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm">
                        <div class="mt-1.5 flex flex-wrap gap-1.5">
                            @foreach ([4, 8, 16, 24] as $preset)
                                <button type="button" wire:click="$set('defaultOdpPortCapacity', '{{ $preset }}')" class="rounded-md border border-slate-200 bg-slate-50 px-2 py-0.5 font-mono text-[11px] font-semibold text-slate-600 hover:border-sky-400 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-300">
                                    {{ $preset }} port
                                </button>
                            @endforeach
                        </div>
                        @error('defaultOdpPortCapacity') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="default-splitter" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Rasio Splitter Tambahan Default</label>
                        <select id="default-splitter" wire:model="defaultSplitterRatio" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="1:2">1:2</option>
                            <option value="1:4">1:4</option>
                            <option value="1:8">1:8</option>
                            <option value="1:16">1:16</option>
                        </select>
                        @error('defaultSplitterRatio') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="default-sfp" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Tipe SFP Default Form PON</label>
                        <input id="default-sfp" type="text" wire:model="defaultSfpType" placeholder="Contoh: GPON SFP C++ 7dBm" maxlength="64" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                        @error('defaultSfpType') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="default-cust-status" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Status Awal Pelanggan Baru</label>
                        <select id="default-cust-status" wire:model="defaultCustomerStatus" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="pending">Pending (Menunggu pemasangan)</option>
                            <option value="active">Aktif (Langsung aktif)</option>
                        </select>
                        @error('defaultCustomerStatus') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="dash-refresh" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Auto-Refresh Dashboard</label>
                        <select id="dash-refresh" wire:model="dashboardAutoRefreshSeconds" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="30">Aktif · Setiap 30 detik</option>
                            <option value="60">Aktif · Setiap 60 detik (Default)</option>
                            <option value="120">Aktif · Setiap 120 detik</option>
                            <option value="0">Nonaktif saat awal dibuka</option>
                        </select>
                        @error('dashboardAutoRefreshSeconds') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 4: Default Peta Jaringan --}}
        <div x-show="tab === 'map'" x-cloak class="noc-card overflow-hidden">
            <div class="noc-stripe-mixed h-1 w-full"></div>
            <div class="space-y-5 p-5 sm:p-6">
                <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Pengaturan Default Peta Jaringan (GIS)</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Menentukan jenis peta, tampilan awal layer, dan koordinat titik tengah peta ketika pertama kali dibuka.
                        </p>
                    </div>
                    <button
                        type="button"
                        wire:click="detectMapCenterFromData"
                        class="inline-flex min-h-9 shrink-0 items-center gap-2 rounded-xl border border-sky-300 bg-sky-50 px-3.5 py-2 text-xs font-semibold text-sky-800 hover:bg-sky-100 dark:border-sky-500/40 dark:bg-sky-500/15 dark:text-sky-300"
                    >
                        Hitung Titik Tengah dari Data GPS
                    </button>
                </div>

                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div>
                        <label for="map-basemap" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Tema Peta Default</label>
                        <select id="map-basemap" wire:model="mapDefaultBasemap" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="satellite">Satelit + Jalan &amp; Toko (Default)</option>
                            <option value="roadmap">Peta Jalan &amp; Toko (Google Maps)</option>
                            <option value="esri">Satelit Esri + Label Jalan/Daerah</option>
                            <option value="street">OpenStreetMap (POI)</option>
                            <option value="dark">NOC Dark (+ Label)</option>
                        </select>
                        @error('mapDefaultBasemap') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="map-layer" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Tampilan Awal Layer</label>
                        <select id="map-layer" wire:model="mapDefaultLayer" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                            <option value="all">Gabungan (ODP + Pelanggan)</option>
                            <option value="odps">Peta Khusus ODP</option>
                            <option value="customers">Peta Khusus Pelanggan</option>
                        </select>
                        @error('mapDefaultLayer') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="map-center" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Koordinat Pusat Awal (Lat, Lng)</label>
                        <input id="map-center" type="text" wire:model="mapDefaultCoordinates" placeholder="-6.5, 107.6 atau link Google Maps" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm">
                        @error('mapDefaultCoordinates') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div>
                        <label for="map-zoom" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Level Zoom Awal (4–18)</label>
                        <input id="map-zoom" type="number" min="4" max="18" wire:model="mapDefaultZoom" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm">
                        @error('mapDefaultZoom') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>
        </div>

        {{-- TAB 5: Pemeliharaan & Info Sistem --}}
        <div x-show="tab === 'maintenance'" x-cloak class="grid grid-cols-1 gap-6 lg:grid-cols-2">
            <article class="noc-card overflow-hidden">
                <div class="noc-stripe-blue h-1 w-full"></div>
                <div class="space-y-4 p-5 sm:p-6">
                    <div>
                        <h2 class="text-base font-bold text-slate-900 dark:text-white">Retensi Backup &amp; Aksi Pemeliharaan</h2>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">
                            Atur batas arsip otomatis sebelum import SQL serta aksi perawatan cache dan reset konfigurasi.
                        </p>
                    </div>

                    <div>
                        <label for="max-backups" class="block text-xs font-semibold text-slate-700 dark:text-slate-300">Maksimal File Backup Otomatis Sebelum Import SQL (3–50)</label>
                        <input id="max-backups" type="number" min="3" max="50" wire:model="maxSafetyBackups" class="mt-1 block min-h-10 w-full rounded-xl border border-slate-300 px-3 py-2 font-mono text-sm">
                        @error('maxSafetyBackups') <p class="mt-1 text-xs text-rose-600 dark:text-rose-400">{{ $message }}</p> @enderror
                    </div>

                    <div class="flex flex-wrap gap-2.5 border-t border-slate-100 pt-4 dark:border-slate-800">
                        <button
                            type="button"
                            wire:click="clearApplicationCache"
                            wire:loading.attr="disabled"
                            class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700 hover:bg-slate-50 dark:border-slate-700 dark:bg-slate-900 dark:text-slate-200 dark:hover:bg-slate-800"
                        >
                            Bersihkan Cache Pengaturan &amp; View
                        </button>
                        <button
                            type="button"
                            wire:click="requestResetDefaults"
                            class="inline-flex min-h-10 items-center rounded-xl border border-amber-300 bg-amber-50 px-4 py-2 text-xs font-semibold text-amber-900 hover:bg-amber-100 dark:border-amber-500/40 dark:bg-amber-500/15 dark:text-amber-300"
                        >
                            Reset Pengaturan ke Default
                        </button>
                    </div>
                </div>
            </article>

            <article class="noc-card overflow-hidden">
                <div class="noc-stripe-mixed h-1 w-full"></div>
                <div class="space-y-4 p-5 sm:p-6">
                    <h2 class="text-base font-bold text-slate-900 dark:text-white">Informasi Lingkungan Server</h2>
                    <dl class="grid grid-cols-2 gap-3 text-xs">
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700/80 dark:bg-slate-900/50">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Versi PHP</dt>
                            <dd class="mt-1 font-mono font-bold text-slate-900 dark:text-white">{{ $systemInfo['php_version'] }}</dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700/80 dark:bg-slate-900/50">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Framework Laravel</dt>
                            <dd class="mt-1 font-mono font-bold text-slate-900 dark:text-white">{{ $systemInfo['laravel_version'] }}</dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700/80 dark:bg-slate-900/50">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Driver Database</dt>
                            <dd class="mt-1 font-mono font-bold uppercase text-slate-900 dark:text-white">{{ $systemInfo['db_connection'] }}</dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700/80 dark:bg-slate-900/50">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Folder Storage</dt>
                            <dd class="mt-1 font-bold {{ $systemInfo['storage_writable'] ? 'text-emerald-600 dark:text-emerald-400' : 'text-rose-600 dark:text-rose-400' }}">
                                {{ $systemInfo['storage_writable'] ? 'Writable (Siap)' : 'Read-Only!' }}
                            </dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700/80 dark:bg-slate-900/50">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Arsip Backup SQL</dt>
                            <dd class="mt-1 font-mono font-bold text-slate-900 dark:text-white">{{ $systemInfo['safety_backups_count'] }} file</dd>
                        </div>
                        <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3 dark:border-slate-700/80 dark:bg-slate-900/50">
                            <dt class="text-[10px] font-bold uppercase tracking-wider text-slate-400">Log Aktivitas / Foto ODP</dt>
                            <dd class="mt-1 font-mono font-bold text-slate-900 dark:text-white">{{ number_format($systemInfo['activity_logs_count']) }} / {{ number_format($systemInfo['odp_photos_count']) }}</dd>
                        </div>
                    </dl>
                </div>
            </article>
        </div>

        {{-- Action Bar --}}
        <div class="noc-card flex flex-col gap-3 p-4 sm:flex-row sm:items-center sm:justify-between">
            <p class="text-xs text-slate-500 dark:text-slate-400">
                Perubahan berlaku di seluruh modul aplikasi segera setelah disimpan.
            </p>
            <button
                type="submit"
                wire:loading.attr="disabled"
                class="noc-box-blue inline-flex min-h-10 items-center justify-center rounded-xl px-5 py-2.5 text-sm font-bold transition hover:brightness-110 disabled:opacity-60"
            >
                <span wire:loading.remove wire:target="save">Simpan Semua Pengaturan</span>
                <span wire:loading wire:target="save">Menyimpan pengaturan...</span>
            </button>
        </div>
    </form>

    <x-confirm-modal
        :open="$confirmResetModal"
        title="Reset pengaturan ke nilai bawaan?"
        message="Seluruh konfigurasi ambang batas, default form, dan peta akan dikembalikan ke bawaan. Logo kustom yang sudah diunggah tetap dipertahankan."
        confirm-action="resetDefaultsConfirmed"
        cancel-action="cancelResetDefaults"
        confirm-label="Ya, reset pengaturan"
    />
</section>
