@extends('layouts.app')

@section('title', 'Berkas terlalu besar | '.$situs->nama_pendek)
@section('deskripsi', 'Berkas yang kamu kirim melebihi batas ukuran. Kecilkan foto atau screenshot dulu, lalu coba unggah lagi dari halaman sebelumnya.')
@section('robots', 'noindex, nofollow')

@section('isi')
    <section class="relative isolate flex min-h-[80svh] items-center px-4 pb-20 pt-32 text-center">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-lg">
            <p class="font-mono text-sm text-merek">413</p>
            <h1 class="judul-bagian mt-4">Berkas terlalu besar</h1>
            <p class="mt-4 text-white/70">Ukuran maksimal gambar {{ \App\Services\PemrosesFoto::maksLabel() }}. Kecilkan foto (misalnya dengan screenshot) lalu coba lagi.</p>
            <div class="mt-8 flex flex-wrap justify-center gap-3">
                @include('errors.kembali')
            </div>
        </div>
    </section>
@endsection
