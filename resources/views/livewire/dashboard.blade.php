<section>
    <div class="mb-8">
        <p class="text-sm font-semibold text-sky-700">Ringkasan</p>
        <h1 class="mt-2 text-2xl font-bold tracking-tight text-slate-900 sm:text-3xl">Dashboard</h1>
        <p class="mt-2 max-w-2xl text-sm leading-6 text-slate-600">
            Fondasi aplikasi SIM FTTH. Data jaringan dan pelanggan akan ditampilkan setelah modul terkait tersedia.
        </p>
    </div>

    <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-4">
        @foreach (['Total OLT', 'Total PON', 'Total ODP', 'Total pelanggan'] as $metric)
            <article class="rounded-2xl border border-slate-200 bg-white p-5 shadow-sm">
                <p class="text-sm font-medium text-slate-600">{{ $metric }}</p>
                <p class="mt-5 text-sm font-semibold text-slate-400">Belum tersedia</p>
                <p class="mt-1 text-xs text-slate-500">Modul data belum diaktifkan</p>
            </article>
        @endforeach
    </div>

    <div class="mt-6 grid gap-6 xl:grid-cols-3">
        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm xl:col-span-2">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <h2 class="text-base font-semibold text-slate-900">Ringkasan jaringan</h2>
                    <p class="mt-1 text-sm text-slate-500">Status kapasitas ODP akan muncul di area ini.</p>
                </div>
                <span class="rounded-full bg-slate-100 px-3 py-1 text-xs font-medium text-slate-600">Menunggu data</span>
            </div>
            <div class="mt-8 rounded-xl border border-dashed border-slate-300 bg-slate-50 px-5 py-10 text-center">
                <p class="text-sm font-medium text-slate-700">Belum ada data jaringan</p>
                <p class="mt-1 text-sm text-slate-500">Dashboard akan terisi setelah struktur data FTTH dibuat pada tahap berikutnya.</p>
            </div>
        </article>

        <article class="rounded-2xl border border-slate-200 bg-white p-6 shadow-sm">
            <h2 class="text-base font-semibold text-slate-900">Tahapan berikutnya</h2>
            <p class="mt-1 text-sm text-slate-500">Modul yang direncanakan sesuai PRD.</p>
            <ul class="mt-5 space-y-4 text-sm">
                <li class="flex gap-3">
                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-sky-600"></span>
                    <span class="text-slate-700">Data wilayah dan infrastruktur jaringan</span>
                </li>
                <li class="flex gap-3">
                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-sky-600"></span>
                    <span class="text-slate-700">Pencarian pelanggan dan jalur koneksi</span>
                </li>
                <li class="flex gap-3">
                    <span class="mt-1 h-2 w-2 shrink-0 rounded-full bg-sky-600"></span>
                    <span class="text-slate-700">Monitoring kapasitas dan peta ODP</span>
                </li>
            </ul>
        </article>
    </div>
</section>
