<!DOCTYPE html>
<html lang="id" class="dark">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0, viewport-fit=cover, interactive-widget=resizes-content">
    <title>Koneksi Database Terputus · {{ config('app.name', 'Bremspace ERP') }}</title>
    <style nonce="{{ request()->attributes->get('csp_nonce') }}">
        *, *::before, *::after { box-sizing: border-box; }
        body {
            margin: 0;
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 1.5rem 1rem;
            background-color: #090D16;
            color: #F1F5F9;
            font-family: ui-sans-serif, system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            line-height: 1.5;
        }
        .wrap { width: 100%; max-width: 34rem; }
        .icon-badge {
            width: 3.5rem;
            height: 3.5rem;
            margin: 0 auto 1.25rem;
            border-radius: 1rem;
            background-color: rgba(245, 166, 35, 0.14);
            border: 1px solid rgba(245, 166, 35, 0.35);
            color: #FBBF24;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .panel {
            background-color: #111827;
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 1rem;
            padding: 1.75rem;
            box-shadow: 0 20px 40px rgba(0, 0, 0, 0.45);
        }
        .status-tag {
            display: inline-block;
            font-size: 0.75rem;
            font-weight: 700;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            color: #FDA4AF;
            background-color: rgba(244, 63, 94, 0.18);
            border: 1px solid rgba(244, 63, 94, 0.35);
            padding: 0.25rem 0.625rem;
            border-radius: 999px;
        }
        h1 {
            margin: 0.75rem 0 0.35rem;
            font-size: 1.375rem;
            font-weight: 700;
            color: #FFFFFF;
            line-height: 1.3;
        }
        .sub { margin: 0; font-size: 0.875rem; color: #94A3B8; }
        code {
            font-family: ui-monospace, SFMono-Regular, Menlo, Monaco, Consolas, monospace;
            font-size: 0.8125rem;
            background-color: #090D16;
            color: #FCD34D;
            padding: 0.125rem 0.4rem;
            border-radius: 0.375rem;
        }
        .divider {
            border-top: 1px solid rgba(255, 255, 255, 0.08);
            margin: 1.25rem 0;
            padding-top: 1.25rem;
        }
        .guide {
            border-left: 2px solid #F59E0B;
            padding: 0.875rem 1rem;
            background-color: rgba(245, 158, 11, 0.06);
        }
        .guide-title {
            font-size: 0.875rem;
            font-weight: 600;
            color: #FFFFFF;
            margin: 0 0 0.5rem;
        }
        .guide ul {
            margin: 0.25rem 0 0.75rem 1rem;
            padding: 0;
            color: #CBD5E1;
            font-size: 0.8125rem;
        }
        .guide li + li { margin-top: 0.25rem; }
        .actions {
            display: flex;
            flex-wrap: wrap;
            gap: 0.75rem;
            margin-top: 1.5rem;
        }
        .btn {
            flex: 1 1 12rem;
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 0.625rem 1rem;
            border-radius: 0.75rem;
            font-size: 0.875rem;
            font-weight: 600;
            text-decoration: none;
            cursor: pointer;
            border: 1px solid transparent;
        }
        .btn-primary { background-color: #4338CA; color: #FFFFFF; }
        .btn-primary:hover { background-color: #3730A3; }
        .btn-secondary { background-color: #1E293B; color: #F1F5F9; border-color: rgba(255, 255, 255, 0.14); }
        .btn-secondary:hover { background-color: #334155; }
        .foot {
            margin-top: 1.25rem;
            text-align: center;
            font-size: 0.75rem;
            color: #94A3B8;
            font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
        }
    </style>
</head>
<body>
    <main class="wrap">
        <div class="icon-badge" aria-hidden="true">
            <svg width="26" height="26" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8">
                <path stroke-linecap="round" stroke-linejoin="round" d="M4 7v10c0 2.21 3.582 4 8 4s8-1.79 8-4V7M4 7c0 2.21 3.582 4 8 4s8-1.79 8-4M4 7c0-2.21 3.582-4 8-4s8 1.79 8 4m0 5c0 2.21-3.582 4-8 4s-8-1.79-8-4" />
            </svg>
        </div>

        <section class="panel" aria-labelledby="db-err-title">
            <span class="status-tag">Database Connection Refused</span>
            <h1 id="db-err-title">Layanan MySQL Tidak Terhubung</h1>
            <p class="sub">
                Aplikasi tidak dapat menghubungi server database di
                <code>{{ $dbHost }}:{{ $dbPort }}</code>
                (Database: <code>{{ $dbName }}</code>).
            </p>

            <div class="divider">
                <p class="guide-title">Langkah Pemulihan</p>
                <div class="guide">
                    <strong style="font-size:0.8125rem;color:#FCD34D;">Opsi 1: Nyalakan Service Database</strong>
                    <ul>
                        <li><strong>Linux / VPS:</strong> Jalankan <code>sudo systemctl start mysql</code> atau <code>mariadb</code>.</li>
                        <li><strong>Docker / Lokal:</strong> Pastikan container atau service MySQL lokal sudah berjalan.</li>
                    </ul>
                    <strong style="font-size:0.8125rem;color:#A5B4FC;">Opsi 2: Gunakan SQLite Standalone</strong>
                    <p style="margin:0.25rem 0 0;font-size:0.8125rem;color:#CBD5E1;">
                        Anda dapat mengalihkan konfigurasi database ke <strong>SQLite</strong> melalui Setup Wizard.
                    </p>
                </div>
            </div>

            <div class="actions">
                <a href="/install.php" class="btn btn-primary">
                    Buka Setup Wizard
                </a>
                <button type="button" onclick="window.location.reload()" class="btn btn-secondary">
                    Coba Hubungkan Ulang
                </button>
            </div>
        </section>

        <p class="foot">{{ config('app.name', 'Bremspace ERP') }} &bull; Database Diagnostics</p>
    </main>
</body>
</html>
