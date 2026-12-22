<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F3F6FB]">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="theme-color" content="#0B2D5C">
    <meta name="sw-url" content="{{ asset('sw.js') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" type="image/svg+xml" href="{{ asset('icons/icon.svg') }}">
    <link rel="apple-touch-icon" href="{{ asset('icons/icon-192.png') }}">
    <title>{{ $title ?? 'VokaLearn | LMS SMK Multi-Sekolah' }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap" media="print" onload="this.media='all'">
    <noscript>
        <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&family=Space+Grotesk:wght@500;600;700&display=swap">
    </noscript>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-dvh antialiased text-slate-800 bg-[#F3F6FB] selection:bg-[#FBBF24] selection:text-[#0B2D5C]">
    <a href="#main-content"
       class="sr-only focus:not-sr-only focus:fixed focus:top-3 focus:left-3 focus:z-50 focus:inline-flex focus:items-center focus:min-h-[44px] focus:px-4 focus:py-2 focus:rounded-xl focus:bg-[#0B2D5C] focus:text-[#FBBF24] focus:text-sm focus:font-bold focus:outline-2 focus:outline-offset-2 focus:outline-[#FBBF24]">
        Lewati ke konten utama
    </a>
    @if(!empty($bare))
        {{ $slot }}
    @else
        <main id="main-content" tabindex="-1" class="min-h-dvh">
            {{ $slot }}
        </main>
    @endif
</body>
</html>
