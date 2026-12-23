<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#011D44">
    <link rel="icon" type="image/png" href="/brand/apnaexim-favicon.png">
    <link rel="apple-touch-icon" href="/apple-touch-icon.png">
    <title inertia>{{ config('app.name', 'ApnaExim') }}</title>
    <script nonce="{{ app('csp-nonce') }}">
        (function () {
            try {
                var stored = localStorage.getItem('apnaexim-theme');
                var prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
                var theme = stored === 'dark' || stored === 'light' ? stored : (prefersDark ? 'dark' : 'light');
                document.documentElement.dataset.theme = theme;
            } catch (e) {}
        })();
    </script>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
    @inertiaHead
</head>
<body class="bg-[var(--color-bg)] text-[var(--color-text)] antialiased">
    @inertia
</body>
</html>

