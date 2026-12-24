@extends('layouts.app')

@section('title', 'Akses ditolak | '.$situs->nama_pendek)
@section('deskripsi', 'Halaman ini hanya untuk peran tertentu. Jika menurutmu ini keliru, hubungi pengurus.')
@section('robots', 'noindex, nofollow')

@section('isi')
    <section class="relative isolate flex min-h-[80svh] items-center px-4 pb-20 pt-32 text-center">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-lg">
            <p class="font-mono text-sm text-merek">403</p>
            <h1 class="judul-bagian mt-4">Akses ditolak</h1>
            <p class="mt-4 text-white/70">Halaman ini hanya untuk peran tertentu. Jika menurutmu ini keliru, hubungi pengurus.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @include('errors.kembali')
                <a href="{{ route('beranda') }}" class="tombol-kedua">Ke beranda</a>
            </div>
        </div>
    </section>
@endsection
