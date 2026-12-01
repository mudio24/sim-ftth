<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>Akses ditolak | {{ config('app.name') }}</title>
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="flex min-h-screen items-center justify-center bg-slate-50 px-4 py-12 font-sans text-slate-900">
        <main class="w-full max-w-lg rounded-2xl border border-slate-200 bg-white p-8 text-center shadow-sm">
            <p class="text-sm font-bold uppercase tracking-widest text-rose-700">403</p>
            <h1 class="mt-3 text-2xl font-bold">Akses ditolak</h1>
            <p class="mt-3 text-sm leading-6 text-slate-600">Akun Anda tidak memiliki izin untuk membuka halaman ini.</p>
            @auth
                <a href="{{ route('dashboard') }}" class="mt-6 inline-flex rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-800">Kembali ke dashboard</a>
            @else
                <a href="{{ route('login') }}" class="mt-6 inline-flex rounded-xl bg-sky-700 px-4 py-2.5 text-sm font-semibold text-white hover:bg-sky-800">Kembali ke login</a>
            @endauth
        </main>
    </body>
</html>
