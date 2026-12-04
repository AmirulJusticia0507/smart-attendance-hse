<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'VisioGuard HR')</title>
    <meta name="theme-color" content="#0f172a">
    <meta name="description" content="VisioGuard smart attendance dan pemantauan keselamatan kerja">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/icon.svg') }}" type="image/svg+xml">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <style>
        body { font-family: system-ui, -apple-system, "Segoe UI", sans-serif; margin: 0; background: #f3f5f9; color: #1f2937; }
        header { background: #0f172a; color: #fff; padding: 1rem 2rem; }
        header a { color: #fff; text-decoration: none; font-weight: 600; }
        main { max-width: 960px; margin: 2rem auto; padding: 0 1rem; }
        table { width: 100%; border-collapse: collapse; background: #fff; }
        th, td { padding: .65rem .8rem; border-bottom: 1px solid #e5e7eb; text-align: left; }
        th { background: #f9fafb; font-size: .8rem; text-transform: uppercase; color: #6b7280; }
        .card { background: #fff; padding: 1.5rem; border-radius: .5rem; box-shadow: 0 1px 2px rgba(0,0,0,.06); }
        .btn { display: inline-block; padding: .5rem .9rem; border-radius: .375rem; border: 0; background: #2563eb; color: #fff; text-decoration: none; cursor: pointer; }
        .btn-secondary { background: #e5e7eb; color: #111827; }
        .alert { padding: .75rem 1rem; border-radius: .375rem; margin-bottom: 1rem; }
        .alert-success { background: #dcfce7; color: #166534; }
        .alert-error { background: #fee2e2; color: #991b1b; }
        .muted { color: #6b7280; font-size: .875rem; }
        .badge { padding: .15rem .5rem; border-radius: 999px; font-size: .75rem; background: #e5e7eb; }
        .badge-ok { background: #dcfce7; color: #166534; }
        .badge-missing { background: #fef3c7; color: #92400e; }
        input[type=file] { display: block; margin: .5rem 0 1rem; }
    </style>
    @stack('styles')
</head>
<body>
    <header>
        <a href="{{ route('admin.employees.index') }}">🛡️ VisioGuard HR</a>
    </header>

    <main>
        @if (session('status'))
            <div class="alert alert-success">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error">
                <ul style="margin:0; padding-left:1.2rem;">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>
    @stack('scripts')
    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => navigator.serviceWorker.register('{{ asset('sw.js') }}'));
        }
    </script>
</body>
</html>
