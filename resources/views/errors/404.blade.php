@extends('layouts.app')

@section('title', 'Halaman tidak ditemukan | '.$situs->nama_pendek)
@section('deskripsi', 'Halaman yang kamu cari tidak ada atau sudah dipindahkan. Kembali ke beranda '.$situs->nama_komunitas.' atau lihat jadwal acara.')
@section('robots', 'noindex, follow')

@section('isi')
    <section class="relative isolate flex min-h-[80svh] items-center px-4 pb-20 pt-32 text-center">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-lg">
            <p class="font-mono text-sm text-merek">404</p>
            <h1 class="judul-bagian mt-4">Halaman tidak ditemukan</h1>
            <p class="mt-4 text-white/70">Mungkin tautannya salah ketik atau halamannya sudah dipindahkan.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('beranda') }}" class="tombol-kedua">Ke beranda</a>
                <a href="{{ route('acara.index') }}" class="tombol-kedua">Lihat acara</a>
            </div>
        </div>
    </section>
@endsection
