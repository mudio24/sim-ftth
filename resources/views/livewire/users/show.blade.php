<section class="mx-auto max-w-4xl space-y-6">
    <x-page-header
        eyebrow="Manajemen Pengguna"
        title="Detail pengguna"
        :description="$user->email"
        :breadcrumbs="[
            ['label' => 'Dashboard', 'url' => route('dashboard')],
            ['label' => 'Manajemen pengguna', 'url' => route('users.index')],
            ['label' => $user->name],
        ]"
    >
        <x-slot:actions>
            <a href="{{ route('users.index') }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">&larr; Kembali ke pengguna</a>
            <a href="{{ route('users.edit', $user) }}" class="noc-box-blue inline-flex min-h-10 items-center rounded-xl px-4 py-2 text-sm font-bold transition hover:brightness-110">Edit &amp; Kredensial</a>
            @if (! auth()->user()->is($user))
                <a href="{{ route('users.reset-password', $user) }}" class="noc-box-amber inline-flex min-h-10 items-center rounded-xl px-4 py-2 text-sm font-bold transition hover:brightness-105">Reset kata sandi</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2 lg:grid-cols-3">
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama</dt><dd class="mt-2 font-semibold text-slate-900">{{ $user->name }}</dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt><dd class="mt-2 break-all font-semibold text-slate-900">{{ $user->email }}</dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Username</dt><dd class="mt-2 font-mono font-semibold text-slate-900">{{ $user->username ?: '—' }}</dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nomor Telepon</dt><dd class="mt-2 font-mono font-semibold text-slate-900">{{ $user->phone ?: '—' }}</dd></div>
        <div class="bg-white p-5">
            <dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Role &amp; Mode Kredensial</dt>
            <dd class="mt-2 flex flex-wrap items-center gap-2">
                <span class="font-semibold text-slate-900">{{ $user->displayRole() }}</span>
                @if ($user->use_custom_permissions)
                    <span class="noc-box-amber rounded-full px-2.5 py-0.5 font-mono text-[10px] font-bold">Custom Akses</span>
                @else
                    <span class="rounded-full bg-slate-100 px-2.5 py-0.5 text-xs font-medium text-slate-600">Preset Template</span>
                @endif
            </dd>
        </div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt><dd class="mt-2"><x-status-badge :active="$user->is_active" /></dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dibuat</dt><dd class="mt-2 text-sm text-slate-700">{{ $user->created_at?->format('d M Y H:i') ?? '—' }}</dd></div>
        <div class="bg-white p-5 sm:col-span-2"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terakhir diperbarui</dt><dd class="mt-2 text-sm text-slate-700">{{ $user->updated_at?->format('d M Y H:i') ?? '—' }}</dd></div>
    </dl>

    <article class="noc-card overflow-hidden">
        <div class="noc-stripe-mixed h-1 w-full"></div>
        <div class="p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Matriks Kredensial Hak Akses Efektif</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $user->use_custom_permissions ? 'Akun ini memakai konfigurasi hak akses custom per user.' : 'Akun ini mengikuti preset template role '.$user->displayRole().'.' }}
                    </p>
                </div>
                <span class="noc-box-blue rounded-full px-3 py-1 font-mono text-xs font-bold">{{ count($effectivePermissions) }} izin aktif</span>
            </div>

            <div class="mt-4 grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($permissionGroups as $groupName => $items)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">{{ $groupName }}</h3>
                        <ul class="mt-2.5 space-y-1.5 text-xs">
                            @foreach ($items as $permKey => $permMeta)
                                @php $granted = in_array($permKey, $effectivePermissions, true); @endphp
                                <li class="flex items-center justify-between gap-2">
                                    <span class="{{ $granted ? 'font-semibold text-slate-900' : 'text-slate-400 line-through' }}">{{ $permMeta['label'] }}</span>
                                    <span class="rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $granted ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-400' }}">
                                        {{ $granted ? 'AKTIF' : 'OFF' }}
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @endforeach
            </div>
        </div>
    </article>
</section>
