@php
    $brand = $appBrand ?? [
        'app_name' => (string) config('app.name', 'SIM FTTH'),
        'app_subtitle' => 'NOC Command Center',
        'company_name' => 'ISP FTTH Operations',
        'logo_url' => null,
        'logo_mime' => 'image/png',
    ];
    $brandInitials = mb_strtoupper(mb_substr(trim($brand['app_name']) ?: 'FT', 0, 2));
@endphp
<x-layouts.guest title="Masuk">
    <section class="w-full max-w-md">
        <div class="mb-7 text-center">
            @if ($brand['logo_url'])
                <div class="mx-auto flex h-16 w-16 items-center justify-center overflow-hidden rounded-2xl border border-slate-200 bg-white p-2 shadow-sm ring-4 ring-sky-500/20 dark:border-slate-700 dark:bg-slate-900 dark:ring-cyan-400/20">
                    <img src="{{ $brand['logo_url'] }}" alt="{{ $brand['app_name'] }}" class="h-full w-full object-contain">
                </div>
            @else
                <div class="noc-box-blue mx-auto flex h-16 w-16 items-center justify-center rounded-2xl text-xl font-extrabold tracking-tight ring-4 ring-sky-500/20 dark:ring-cyan-400/20">
                    {{ $brandInitials }}
                </div>
            @endif
            <div class="mt-4 inline-flex items-center gap-2 rounded-full border border-emerald-200 bg-emerald-50 px-3 py-1 text-[11px] font-bold uppercase tracking-wider text-emerald-700 dark:border-emerald-500/30 dark:bg-emerald-500/10 dark:text-emerald-300">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-emerald-400 opacity-75"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-emerald-500"></span>
                </span>
                {{ $brand['app_subtitle'] }}
            </div>
            <h1 class="mt-3 text-2xl font-bold tracking-tight text-slate-900 dark:text-white">Masuk ke {{ $brand['app_name'] }}</h1>
            <p class="mt-1.5 text-sm text-slate-600 dark:text-slate-400">{{ $brand['company_name'] }} &mdash; Gunakan akun yang dibuat administrator.</p>
        </div>

        <form method="POST" action="{{ route('login.store') }}" class="noc-card overflow-hidden">
            @csrf
            <div class="noc-stripe-mixed h-1.5 w-full"></div>

            <div class="space-y-5 p-6 sm:p-8">
                <div>
                    <label for="email" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Email / Username / No. Telepon</label>
                    <input
                        id="email"
                        name="email"
                        type="text"
                        value="{{ old('email') }}"
                        required
                        autofocus
                        autocomplete="username"
                        placeholder="admin@noc.com, username, atau 0812..."
                        class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-950/70 dark:text-white dark:placeholder-slate-500 dark:focus:border-cyan-400 dark:focus:ring-cyan-400/20"
                        aria-describedby="{{ $errors->has('email') ? 'email-error' : '' }}"
                    >
                    @error('email')
                        <p id="email-error" class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="password" class="block text-sm font-semibold text-slate-700 dark:text-slate-200">Kata sandi</label>
                    <input
                        id="password"
                        name="password"
                        type="password"
                        required
                        autocomplete="current-password"
                        placeholder="••••••••"
                        class="mt-2 block w-full rounded-xl border border-slate-300 bg-white px-3.5 py-2.5 text-sm text-slate-900 shadow-xs outline-none transition focus:border-blue-500 focus:ring-2 focus:ring-blue-500/20 dark:border-slate-700 dark:bg-slate-950/70 dark:text-white dark:placeholder-slate-500 dark:focus:border-cyan-400 dark:focus:ring-cyan-400/20"
                    >
                    @error('password')
                        <p class="mt-2 text-sm text-rose-600 dark:text-rose-400">{{ $message }}</p>
                    @enderror
                </div>

                <label class="flex items-center gap-2 text-sm text-slate-600 dark:text-slate-400">
                    <input type="checkbox" name="remember" value="1" class="rounded border-slate-300 text-blue-600 focus:ring-blue-500 dark:border-slate-700 dark:bg-slate-900">
                    Ingat saya
                </label>

                <button
                    type="submit"
                    class="noc-box-blue w-full rounded-xl px-4 py-3 text-sm font-bold tracking-wide transition hover:brightness-110 focus:outline-none focus:ring-2 focus:ring-cyan-400 focus:ring-offset-2 dark:focus:ring-offset-slate-900"
                >
                    Masuk ke Console
                </button>
            </div>
        </form>
    </section>
</x-layouts.guest>
