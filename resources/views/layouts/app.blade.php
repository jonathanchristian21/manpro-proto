<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="#f7f7f4">
        <meta name="color-scheme" content="light dark">
        <meta name="page-type" content="software">
        <meta name="site-kind" content="software">

        <title>@yield('title', 'Overview') · Pathway</title>
        <meta name="description" content="@yield('meta_description', 'Pathway · academic planning from your curriculum.')">
        <meta name="robots" content="noindex, nofollow">

        <script>
            (() => {
                let stored = null;

                try {
                    stored = localStorage.getItem('pathway.theme');
                } catch (error) {
                    // Storage can be blocked; fall back to the system preference below.
                }

                const theme = stored === 'light' || stored === 'dark'
                    ? stored
                    : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');

                document.documentElement.dataset.theme = theme;
                document.querySelector('meta[name="theme-color"]').setAttribute('content', theme === 'dark' ? '#12110e' : '#f7f7f4');
            })();
        </script>

        @fonts
        @vite('resources/css/app.css')
    </head>
    <body class="@yield('body_class')">
        <a class="skip-link" href="#main-content">Skip to main content</a>

        <x-site-header :student="$student" :academic-year="$academicYear" :university="$university" />

        <main id="main-content" class="site-main">
            @yield('content')
        </main>

        <x-site-footer :footer="$footer" :university="$university" />

        <div class="toast-region" id="toast-region" role="status" aria-live="polite" aria-atomic="false"></div>

        @stack('dialogs')
        @stack('page-data')

        @vite('resources/js/app.js')
    </body>
</html>
