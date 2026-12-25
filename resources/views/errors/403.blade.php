<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Akses ditolak | {{ config('app.name') }}</title>
        <script>
            if ((localStorage.getItem('simftth-theme') ?? 'dark') === 'dark') {
                document.documentElement.classList.add('dark');
            }
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="noc-grid-canvas flex min-h-screen items-center justify-center bg-slate-50 px-4 py-12 font-sans text-slate-900 dark:text-slate-100">
        <main data-tab-error="403" class="noc-card w-full max-w-lg overflow-hidden text-center">
            <div class="noc-box-amber h-1.5 w-full"></div>
            <div class="p-8">
                <p class="font-mono text-sm font-extrabold uppercase tracking-widest text-orange-600 dark:text-amber-400">ERROR 403</p>
                <h1 class="mt-3 text-2xl font-bold text-slate-900 dark:text-white">Akses ditolak</h1>
                <p class="mt-3 text-sm leading-6 text-slate-600 dark:text-slate-400">Akun Anda tidak memiliki izin untuk membuka halaman ini.</p>
                @auth
                    <a href="{{ route('dashboard') }}" class="noc-box-blue mt-6 inline-flex rounded-xl px-5 py-2.5 text-sm font-semibold transition hover:brightness-110">Kembali ke dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="noc-box-blue mt-6 inline-flex rounded-xl px-5 py-2.5 text-sm font-semibold transition hover:brightness-110">Kembali ke login</a>
                @endauth
            </div>
        </main>
    </body>
</html>
