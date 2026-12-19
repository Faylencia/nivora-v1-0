<!DOCTYPE html>
<html lang="id">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <script>
            (() => {
                let preference = 'light';
                try { preference = localStorage.getItem('nivora.theme') || 'light'; } catch {}
                const dark = preference === 'dark' || (preference === 'system' && window.matchMedia('(prefers-color-scheme: dark)').matches);
                document.documentElement.dataset.themePreference = preference;
                document.documentElement.dataset.theme = dark ? 'dark' : 'light';
            })();
        </script>
        <title>@yield('title', 'Nivora')</title>
        <link rel="icon" type="image/png" href="{{ asset('images/nivora-logo.png') }}">
        <meta property="og:image" content="{{ asset('images/nivora-logo.png') }}">
        <meta name="twitter:card" content="summary_large_image">
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
        @vite(['resources/css/app.css', 'resources/js/app.js'])
    </head>
    <body class="ni-page text-[#1f2544] antialiased">
        <div class="min-h-screen">
            @yield('content')
        </div>
    </body>
</html>
