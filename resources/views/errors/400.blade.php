@extends('layouts.app')

@section('title', 'Permintaan tidak dikenali | '.$situs->nama_pendek)
@section('deskripsi', 'Alamat yang dibuka berisi parameter yang tidak dikenali. Kembali ke beranda '.$situs->nama_komunitas.' atau lihat jadwal acara.')
@section('robots', 'noindex, nofollow')

@section('isi')
    <section class="relative isolate flex min-h-[80svh] items-center px-4 pb-20 pt-32 text-center">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-lg">
            <p class="font-mono text-sm text-merek">400</p>
            <h1 class="judul-bagian mt-4">Permintaan tidak dikenali</h1>
            <p class="mt-4 text-white/70">Alamat yang kamu buka berisi parameter yang tidak kami kenali. Coba buka halamannya lagi dari menu.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                <a href="{{ route('beranda') }}" class="tombol-kedua">Ke beranda</a>
                <a href="{{ route('acara.index') }}" class="tombol-kedua">Lihat acara</a>
            </div>
        </div>
    </section>
@endsection
