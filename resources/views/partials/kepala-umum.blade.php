{{-- Bagian <head> yang sama untuk layout publik & admin: favicon, manifest, verifikasi, geo, analytics --}}
@if ($situs->favicon_gambar)
    <link rel="icon" type="image/png" sizes="32x32" href="{{ \App\Services\PemrosesFoto::ikon($situs->favicon_gambar, 32) }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ \App\Services\PemrosesFoto::ikon($situs->favicon_gambar, 180) }}">
@else
    <link rel="icon" href="/favicon.svg" type="image/svg+xml">
@endif
<link rel="manifest" href="{{ route('manifest') }}">
@if ($situs->verifikasi_google)
    <meta name="google-site-verification" content="{{ $situs->verifikasi_google }}">
@endif
@if ($situs->verifikasi_bing)
    <meta name="msvalidate.01" content="{{ $situs->verifikasi_bing }}">
@endif
@php
    [$geoLintang, $geoBujur] = array_map('trim', array_pad(explode(',', $situs->geo_koordinat), 2, ''));
@endphp
<meta name="geo.region" content="{{ $situs->geo_wilayah }}">
<meta name="geo.placename" content="{{ $situs->geo_tempat }}">
@if ($geoLintang !== '' && $geoBujur !== '')
    <meta name="geo.position" content="{{ $geoLintang }};{{ $geoBujur }}">
    <meta name="ICBM" content="{{ $geoLintang }}, {{ $geoBujur }}">
@endif
<link rel="alternate" type="text/plain" title="Ringkasan untuk AI (llms.txt)" href="{{ route('llms') }}">
