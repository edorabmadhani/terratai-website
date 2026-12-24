@extends('layouts.app')

@section('title', 'Terlalu banyak percobaan | '.$situs->nama_pendek)
@section('deskripsi', 'Kamu mengirim terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.')
@section('robots', 'noindex, nofollow')

@section('isi')
    <section class="relative isolate flex min-h-[80svh] items-center px-4 pb-20 pt-32 text-center">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-lg">
            <p class="font-mono text-sm text-merek">429</p>
            <h1 class="judul-bagian mt-4">Terlalu banyak percobaan</h1>
            <p class="mt-4 text-white/70">Kamu mengirim terlalu banyak permintaan dalam waktu singkat. Tunggu sebentar lalu coba lagi.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @include('errors.kembali')
                <a href="{{ route('beranda') }}" class="tombol-kedua">Ke beranda</a>
            </div>
        </div>
    </section>
@endsection
