@php
    $htmlLang = str_replace('_', '-', app()->getLocale());
    $direction = (config('locales.supported.' . app()->getLocale() . '.rtl') ?? false) ? 'rtl' : 'ltr';
@endphp
<!DOCTYPE html>
<html class="h-full" dir="{{ $direction }}" lang="{{ $htmlLang }}">
<head>
    <meta charset="utf-8" />
    <meta content="width=device-width, initial-scale=1, shrink-to-fit=no" name="viewport" />
    {{-- The app's pages are behind sign-in: search engines are kept to the marketing page and the user guide. --}}
    <meta content="noindex, nofollow" name="robots" />
    <meta content="{{ config('app.name', 'Flow Ledger') }}" name="application-name" />
    <link href="{{ asset('assets/media/app/favicon.ico') }}?v=3" rel="icon" type="image/x-icon" />
    <link href="{{ asset('assets/media/app/favicon-16x16.png') }}?v=3" rel="icon" sizes="16x16" type="image/png" />
    <link href="{{ asset('assets/media/app/favicon-32x32.png') }}?v=3" rel="icon" sizes="32x32" type="image/png" />
    <link href="{{ asset('assets/media/app/favicon-48x48.png') }}?v=3" rel="icon" sizes="48x48" type="image/png" />
    <link href="{{ asset('assets/media/app/apple-touch-icon.png') }}?v=3" rel="apple-touch-icon" />
    <link href="{{ asset('site.webmanifest') }}?v=3" rel="manifest" />
    <link href="https://fonts.googleapis.com/css2?family=Geist:wght@300;400;500;600;700&family=Geist+Mono:wght@400;500;600&display=swap" rel="stylesheet" />
    <script>
        (function () {
            let themeMode = localStorage.getItem('sgh-theme') || 'light';
            if (themeMode === 'system') {
                themeMode = window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            }
            document.documentElement.classList.add(themeMode);
        })();
    </script>
    @vite(['resources/css/app.css', 'resources/js/app.tsx'])
    <x-inertia::head>
        <title>{{ config('app.name', 'Flow Ledger') }}</title>
    </x-inertia::head>
</head>
<body class="antialiased flex h-full text-base text-foreground bg-background">
<x-inertia::app />
</body>
</html>
