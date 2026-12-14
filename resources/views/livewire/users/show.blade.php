<section class="mx-auto max-w-3xl">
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
            <a href="{{ route('users.edit', $user) }}" class="inline-flex min-h-10 items-center rounded-xl border border-slate-300 bg-white px-4 py-2 text-sm font-semibold text-slate-700 hover:bg-slate-50">Edit</a>
            @if (! auth()->user()->is($user))
                <a href="{{ route('users.reset-password', $user) }}" class="inline-flex min-h-10 items-center rounded-xl bg-slate-900 px-4 py-2 text-sm font-semibold text-white hover:bg-slate-700">Reset kata sandi</a>
            @endif
        </x-slot:actions>
    </x-page-header>

    <dl class="grid gap-px overflow-hidden rounded-2xl border border-slate-200 bg-slate-200 sm:grid-cols-2">
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Nama</dt><dd class="mt-2 font-semibold text-slate-900">{{ $user->name }}</dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Email</dt><dd class="mt-2 break-all font-semibold text-slate-900">{{ $user->email }}</dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Role</dt><dd class="mt-2 capitalize font-semibold text-slate-900">{{ $user->roles->pluck('name')->join(', ') ?: '—' }}</dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Status</dt><dd class="mt-2 font-semibold {{ $user->is_active ? 'text-emerald-700' : 'text-slate-500' }}">{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Dibuat</dt><dd class="mt-2 text-sm text-slate-700">{{ $user->created_at?->format('d M Y H:i') ?? '—' }}</dd></div>
        <div class="bg-white p-5"><dt class="text-xs font-semibold uppercase tracking-wide text-slate-500">Terakhir diperbarui</dt><dd class="mt-2 text-sm text-slate-700">{{ $user->updated_at?->format('d M Y H:i') ?? '—' }}</dd></div>
    </dl>
</section>
