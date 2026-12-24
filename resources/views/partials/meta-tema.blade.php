{{-- Warna bilah peramban + color-scheme, sama untuk layout publik & panel. Bawaan terang; gelap hanya bila dipilih (cookie "tema").
     data-* dipakai JS tombol tema untuk mengganti tanpa memuat ulang. --}}
@php($gelap = \App\Support\Tema::pilihan() === 'gelap')
<meta name="theme-color" content="{{ $gelap ? '#050f26' : '#ffffff' }}" data-gelap="#050f26" data-terang="#ffffff">
<meta name="color-scheme" content="{{ $gelap ? 'dark' : 'light' }}">
