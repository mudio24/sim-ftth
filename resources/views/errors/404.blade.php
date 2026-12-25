<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Halaman tidak ditemukan | {{ config('app.name') }}</title>
        <script>
            if ((localStorage.getItem('simftth-theme') ?? 'dark') === 'dark') {
                document.documentElement.classList.add('dark');
            }
            // Bersihkan tab workspace usang yang mengarah ke URL 404 ini
            try {
                const currentPath = window.location.pathname;
                for (let i = 0; i < localStorage.length; i += 1) {
                    const key = localStorage.key(i);
                    if (!key || !key.startsWith('simftth-tabs-') || key.endsWith(':closed')) {
                        continue;
                    }
                    const parsed = JSON.parse(localStorage.getItem(key) || '[]');
                    if (Array.isArray(parsed)) {
                        const cleaned = parsed.filter((t) => !t || t.key === 'dashboard' || t.path !== currentPath);
                        if (cleaned.length !== parsed.length) {
                            localStorage.setItem(key, JSON.stringify(cleaned));
                        }
                    }
                }
            } catch {}
        </script>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="noc-grid-canvas flex min-h-screen items-center justify-center bg-slate-50 px-4 py-12 font-sans text-slate-900 dark:text-slate-100">
        <main data-tab-error="404" class="noc-card w-full max-w-lg overflow-hidden text-center">
            <div class="noc-box-amber h-1.5 w-full"></div>
            <div class="p-8">
                <p class="font-mono text-sm font-extrabold uppercase tracking-widest text-orange-600 dark:text-amber-400">ERROR 404</p>
                <h1 class="mt-3 text-2xl font-bold text-slate-900 dark:text-white">Data atau halaman tidak ditemukan</h1>
                <p class="mt-3 text-sm leading-6 text-slate-600 dark:text-slate-400">Halaman yang Anda buka mungkin sudah dihapus atau tautannya sudah tidak berlaku.</p>
                @auth
                    <a href="{{ route('dashboard') }}" class="noc-box-blue mt-6 inline-flex rounded-xl px-5 py-2.5 text-sm font-semibold transition hover:brightness-110">Kembali ke dashboard</a>
                @else
                    <a href="{{ route('login') }}" class="noc-box-blue mt-6 inline-flex rounded-xl px-5 py-2.5 text-sm font-semibold transition hover:brightness-110">Kembali ke login</a>
                @endauth
            </div>
        </main>
    </body>
</html>
