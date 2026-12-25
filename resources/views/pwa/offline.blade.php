<!DOCTYPE html>
<html lang="id" class="dark">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="theme-color" content="#061024">
        <title>Koneksi Terputus | {{ config('app.name', 'SIM FTTH') }}</title>
        <style>
            * { box-sizing: border-box; }
            body {
                margin: 0;
                min-height: 100vh;
                display: flex;
                align-items: center;
                justify-content: center;
                padding: 20px;
                font-family: ui-sans-serif, system-ui, -apple-system, Segoe UI, Roboto, sans-serif;
                background: linear-gradient(150deg, #050b18 0%, #07142d 50%, #0a1d40 100%);
                color: #e2e8f0;
            }
            .card {
                width: 100%;
                max-width: 400px;
                border-radius: 20px;
                border: 1px solid #1e2d45;
                background: rgba(15, 23, 41, 0.96);
                padding: 28px 24px;
                text-align: center;
                box-shadow: 0 24px 48px rgba(2, 6, 23, 0.65);
            }
            .badge {
                display: inline-block;
                padding: 4px 10px;
                border-radius: 999px;
                font-size: 11px;
                font-weight: 700;
                letter-spacing: 0.05em;
                text-transform: uppercase;
                background: rgba(245, 158, 11, 0.16);
                color: #fcd34d;
                border: 1px solid rgba(251, 191, 36, 0.35);
            }
            h1 { margin: 14px 0 8px; font-size: 20px; color: #ffffff; }
            p { margin: 0 0 22px; font-size: 13px; line-height: 1.55; color: #94a3b8; }
            .actions { display: flex; gap: 10px; justify-content: center; flex-wrap: wrap; }
            .btn {
                border: 0;
                border-radius: 12px;
                padding: 10px 16px;
                font-size: 13px;
                font-weight: 700;
                cursor: pointer;
                text-decoration: none;
            }
            .btn-primary { background: #0369a1; color: #ffffff; }
            .btn-ghost { background: #132038; color: #cbd5e1; border: 1px solid #24344d; }
        </style>
    </head>
    <body>
        <main class="card">
            <span class="badge">Offline Mode</span>
            <h1>Tidak Ada Koneksi Internet</h1>
            <p>Aplikasi membutuhkan koneksi internet untuk memuat data pelanggan, ODP, dan peta terbaru dari server NOC.</p>
            <div class="actions">
                <button type="button" class="btn btn-primary" onclick="window.location.reload()">Coba Muat Ulang</button>
                <a href="/dashboard" class="btn btn-ghost">Ke Dashboard</a>
            </div>
        </main>
    </body>
</html>
