<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<title>@yield('title', 'AQWA Gym & Fitness Center — Ujung Berung, Bandung')</title>
<meta name="description" content="@yield('description', 'Gym & fitness center di Ujung Berung, Bandung. Laki & perempuan dipisah, jadwal Ikhwan & Akhwat. Full AC, alat lengkap, parkir gratis.')">
<meta name="theme-color" content="#111030">
<meta property="og:title" content="@yield('og_title', 'AQWA Gym & Fitness Center')">
<meta property="og:description" content="@yield('og_description', 'Gym & fitness center di Ujung Berung, Bandung. Laki & perempuan dipisah, dengan jadwal Ikhwan dan Akhwat.')">
<meta property="og:image" content="{{ asset('assets/img/hero-gym.webp') }}">
<meta property="og:type" content="website">
<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="icon" href="{{ asset('assets/img/favicon.png') }}" type="image/png">
<link rel="preload" as="image" href="{{ asset('assets/img/hero-gym.webp') }}">
<link rel="stylesheet" href="{{ asset('assets/css/style.css') }}?v={{ filemtime(public_path('assets/css/style.css')) }}">
@stack('head')
</head>
<body id="top">

<a class="skip-link" href="#main">Lewati ke konten</a>

@include('partials.header')

<main id="main">
    @yield('content')
</main>

@include('partials.footer')

@include('partials.floating')

@stack('scripts')
</body>
</html>
