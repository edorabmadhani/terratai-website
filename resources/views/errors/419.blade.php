@extends('layouts.app')

@section('title', 'Halaman kedaluwarsa | '.$situs->nama_pendek)
@section('deskripsi', 'Formulir terlalu lama dibiarkan terbuka sehingga sesi berakhir. Muat ulang halaman lalu kirim lagi.')
@section('robots', 'noindex, nofollow')

@section('isi')
    <section class="relative isolate flex min-h-[80svh] items-center px-4 pb-20 pt-32 text-center">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-lg">
            <p class="font-mono text-sm text-merek">419</p>
            <h1 class="judul-bagian mt-4">Halaman kedaluwarsa</h1>
            <p class="mt-4 text-white/70">Formulir terlalu lama dibiarkan terbuka sehingga sesi berakhir. Muat ulang halaman lalu kirim lagi.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @include('errors.kembali')
                <a href="{{ route('beranda') }}" class="tombol-kedua">Ke beranda</a>
            </div>
        </div>
    </section>
@endsection
