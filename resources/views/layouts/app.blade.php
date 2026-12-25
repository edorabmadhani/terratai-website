<!DOCTYPE html>
<html lang="id" @if ($tema = \App\Support\Tema::pilihan()) data-tema="{{ $tema }}" @endif @if ($situs->ga4_id) data-ga4="{{ $situs->ga4_id }}" @endif>
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    @php
        // Isi @section('x', '…') sudah di-escape Blade: urai sekali, lalu {{ }} di bawah meng-escape tepat satu kali
        $bagian = fn (string $nama) => html_entity_decode(trim($__env->yieldContent($nama)), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $judulHalaman = $bagian('title') ?: $situs->seo_judul;
        $deskripsiHalaman = $bagian('deskripsi') ?: $situs->seo_deskripsi;
        $kanonik = $bagian('canonical') ?: url()->current();
        $robots = $situs->disembunyikan() ? 'noindex, nofollow' : (trim($__env->yieldContent('robots')) ?: 'index, follow, max-image-preview:large');
        // Gambar berbagi: dari halaman (foto acara/blog/karya) → gambar situs di Pengaturan → bawaan
        $gambarOg = $bagian('og_gambar') ?: $situs->og_gambar ?: \App\Support\Seo::GAMBAR_BAWAAN;
    @endphp
    <title>{{ $judulHalaman }}</title>
    <meta name="description" content="{{ $deskripsiHalaman }}">
    <meta name="robots" content="{{ $robots }}">
    <link rel="canonical" href="{{ $kanonik }}">
    @include('partials.meta-tema')
    @include('partials.kepala-umum')
    <meta property="og:locale" content="id_ID">
    <meta property="og:type" content="@yield('og_tipe', 'website')">
    <meta property="og:site_name" content="{{ $situs->nama_komunitas }}">
    <meta property="og:title" content="{{ $judulHalaman }}">
    <meta property="og:description" content="{{ $deskripsiHalaman }}">
    <meta property="og:url" content="{{ $kanonik }}">
    @if ($gambarOg)
        <meta property="og:image" content="{{ url($gambarOg) }}">
        <meta property="og:image:width" content="1200">
        <meta property="og:image:height" content="630">
        <meta property="og:image:alt" content="{{ $judulHalaman }}">
        <meta name="twitter:image" content="{{ url($gambarOg) }}">
    @endif
    <meta name="twitter:card" content="{{ $gambarOg ? 'summary_large_image' : 'summary' }}">
    <meta name="twitter:title" content="{{ $judulHalaman }}">
    <meta name="twitter:description" content="{{ $deskripsiHalaman }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('jsonld')
    @stack('kepala')
</head>
<body class="min-h-screen overflow-x-clip">
    <a href="#isi" class="lewati">Lewati ke isi</a>
    @include('partials.nav')
    <main id="isi" class="relative z-[2]">
        @yield('isi')
    </main>
    @include('partials.footer')
</body>
</html>
