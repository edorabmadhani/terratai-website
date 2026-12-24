@extends('layouts.app')

@section('title', 'Kembali ke aplikasi | '.$situs->nama_pendek)
@section('robots', 'noindex, nofollow')

@push('kepala')
    <meta http-equiv="refresh" content="0;url={{ $tujuan }}">
@endpush

@section('isi')
    <section class="pb-24 pt-32 sm:pt-40">
        <div class="mx-auto max-w-xl px-4 text-center sm:px-6">
            <h1 class="judul-bagian">Mengembalikan ke aplikasi…</h1>
            <p class="mt-6 text-white/70">Jika tidak berpindah otomatis, <a href="{{ $tujuan }}" class="tautan">lanjutkan ke {{ $host }}</a>.</p>
        </div>
    </section>
@endsection
