<section class="mx-auto max-w-5xl space-y-6">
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
            @if ($canEditUser)
                <a href="{{ route('users.edit', $user) }}" class="noc-box-blue inline-flex min-h-10 items-center rounded-xl px-4 py-2 text-sm font-bold transition hover:brightness-110">Edit &amp; Kredensial</a>
            @endif
            @if ($canResetPassword)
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
        <div class="space-y-5 p-6">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <h2 class="text-base font-bold text-slate-900">Matriks Kredensial Hak Akses Efektif</h2>
                    <p class="mt-0.5 text-xs text-slate-500">
                        {{ $user->use_custom_permissions ? 'Akun ini memakai konfigurasi hak akses custom per user.' : 'Akun ini mengikuti preset template role '.$user->displayRole().'.' }}
                    </p>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    @if ($user->use_custom_permissions && count($permissionDiff['added']) > 0)
                        <span class="rounded-full bg-emerald-100 px-2.5 py-0.5 font-mono text-[10px] font-bold text-emerald-800">+{{ count($permissionDiff['added']) }} tambahan</span>
                    @endif
                    @if ($user->use_custom_permissions && count($permissionDiff['removed']) > 0)
                        <span class="rounded-full bg-rose-100 px-2.5 py-0.5 font-mono text-[10px] font-bold text-rose-800">-{{ count($permissionDiff['removed']) }} dicabut</span>
                    @endif
                    <span class="noc-box-blue rounded-full px-3 py-1 font-mono text-xs font-bold">{{ count($effectivePermissions) }} izin aktif</span>
                </div>
            </div>

            @foreach ($permissionMatrix as $groupName => $rows)
                <div class="overflow-hidden rounded-xl border border-slate-200 bg-white">
                    <div class="border-b border-slate-200 bg-slate-50 px-4 py-2 text-xs font-bold uppercase tracking-wider text-slate-600">{{ $groupName }}</div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                            <thead class="bg-slate-50/70 text-[10px] font-bold uppercase tracking-wider text-slate-500">
                                <tr>
                                    <th class="px-4 py-2 text-left">Menu / Modul</th>
                                    <th class="w-16 px-2 py-2 text-center">Lihat</th>
                                    <th class="w-16 px-2 py-2 text-center">Tambah</th>
                                    <th class="w-16 px-2 py-2 text-center">Edit</th>
                                    <th class="w-16 px-2 py-2 text-center">Hapus</th>
                                    <th class="w-36 px-2 py-2 text-center">Khusus</th>
                                    <th class="w-24 px-3 py-2 text-center">Status</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($rows as $row)
                                    @php
                                        $rowKeys = array_values(array_map(static fn ($p) => $p['key'], $row['permissions']));
                                        $activeCount = count(array_intersect($rowKeys, $effectivePermissions));
                                    @endphp
                                    <tr>
                                        <td class="px-4 py-2.5 font-semibold text-slate-800">{{ $row['label'] }}</td>
                                        @foreach (['view', 'create', 'edit', 'delete', 'extra'] as $col)
                                            @php $perm = $row['permissions'][$col] ?? null; @endphp
                                            <td class="px-2 py-2.5 text-center">
                                                @if ($perm)
                                                    @php
                                                        $granted = in_array($perm['key'], $effectivePermissions, true);
                                                        $isAdded = $user->use_custom_permissions && in_array($perm['key'], $permissionDiff['added'], true);
                                                        $isRemoved = $user->use_custom_permissions && in_array($perm['key'], $permissionDiff['removed'], true);
                                                    @endphp
                                                    <span
                                                        class="inline-flex rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $granted ? ($isAdded ? 'bg-emerald-100 text-emerald-800 ring-1 ring-emerald-400' : 'bg-emerald-50 text-emerald-700') : ($isRemoved ? 'bg-rose-100 text-rose-800 ring-1 ring-rose-400' : 'bg-slate-100 text-slate-400') }}"
                                                        title="{{ $perm['label'] }}"
                                                    >
                                                        {{ $granted ? '✓' : '—' }}
                                                    </span>
                                                @else
                                                    <span class="text-slate-200">&mdash;</span>
                                                @endif
                                            </td>
                                        @endforeach
                                        <td class="px-3 py-2.5 text-center font-mono text-[10px] font-bold">
                                            @if ($activeCount === count($rowKeys))
                                                <span class="rounded-full bg-emerald-50 px-2 py-0.5 text-emerald-700">FULL</span>
                                            @elseif ($activeCount === 0)
                                                <span class="rounded-full bg-slate-100 px-2 py-0.5 text-slate-400">OFF</span>
                                            @else
                                                <span class="rounded-full bg-sky-50 px-2 py-0.5 text-sky-700">{{ $activeCount }}/{{ count($rowKeys) }}</span>
                                            @endif
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            <div class="grid grid-cols-1 gap-4 md:grid-cols-2">
                @foreach ($permissionExtras as $groupName => $items)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-4">
                        <h3 class="text-xs font-bold uppercase tracking-wider text-slate-600">{{ $groupName }}</h3>
                        <ul class="mt-2.5 space-y-1.5 text-xs">
                            @foreach ($items as $permKey => $permMeta)
                                @php
                                    $granted = in_array($permKey, $effectivePermissions, true);
                                    $isAdded = $user->use_custom_permissions && in_array($permKey, $permissionDiff['added'], true);
                                    $isRemoved = $user->use_custom_permissions && in_array($permKey, $permissionDiff['removed'], true);
                                @endphp
                                <li class="flex items-center justify-between gap-2">
                                    <span class="flex min-w-0 flex-wrap items-center gap-1.5">
                                        <span class="{{ $granted ? 'font-semibold text-slate-900' : 'text-slate-400 line-through' }}">{{ $permMeta['label'] }}</span>
                                        @if ($isAdded)
                                            <span class="rounded bg-emerald-100 px-1.5 py-0.5 font-mono text-[9px] font-bold text-emerald-800">+ Tambahan</span>
                                        @elseif ($isRemoved)
                                            <span class="rounded bg-rose-100 px-1.5 py-0.5 font-mono text-[9px] font-bold text-rose-800">- Dicabut</span>
                                        @endif
                                    </span>
                                    <span class="shrink-0 rounded-full px-2 py-0.5 font-mono text-[10px] font-bold {{ $granted ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-100 text-slate-400' }}">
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
