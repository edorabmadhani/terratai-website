@extends('layouts.app')

@section('title', ($kategori ? \App\Support\Minat::semua()[$kategori]['singkat'].' — ' : '').'Blog AI | '.$situs->nama_pendek)
@section('deskripsi', $kategori
    ? 'Tulisan '.\App\Support\Minat::label($kategori).' dari anggota '.$situs->nama_komunitas.': tips, tutorial, dan pengalaman memakai AI untuk pemula sampai yang sudah mahir.'
    : 'Tips, tutorial, dan rekap meetup seputar AI dari anggota '.$situs->nama_komunitas.'. Ditulis untuk pemula sampai yang sudah mahir.')
@if ($kategori && $daftar->isEmpty())
    @section('robots', 'noindex, follow')
@endif
@section('canonical', $daftar->currentPage() > 1 ? $daftar->url($daftar->currentPage()) : ($kategori ? route('blog.index', ['kategori' => $kategori]) : route('blog.index')))

@push('jsonld')
    <link rel="alternate" type="application/rss+xml" title="Blog {{ $situs->nama_komunitas }}" href="{{ route('blog.feed') }}">
@endpush

@section('isi')
    <section class="relative isolate overflow-hidden pb-10 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <p class="label-mono">Blog</p>
            <h1 class="judul-bagian mt-3">Catatan belajar AI bareng</h1>
            <p class="mt-5 max-w-2xl leading-relaxed text-white/70">Tips, tutorial, dan rekap meetup dari anggota komunitas.</p>
            <nav class="-mx-4 mt-8 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="Kategori">
                <ul class="flex gap-2">
                    <li><a href="{{ route('blog.index') }}" @class(['tombol-kecil whitespace-nowrap', '!border-merek/50 !bg-merek/10' => ! $kategori])>Semua</a></li>
                    @foreach (\App\Support\Minat::semua() as $slugKat => $kat)
                        <li><a href="{{ route('blog.index', ['kategori' => $slugKat]) }}" @class(['tombol-kecil whitespace-nowrap', '!border-merek/50 !bg-merek/10' => $kategori === $slugKat])>{{ $kat['singkat'] }}</a></li>
                    @endforeach
                </ul>
            </nav>
        </div>
    </section>
    <section class="pb-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            @if ($daftar->isEmpty())
                <div class="panel-kaca p-10 text-center">
                    <x-ikon nama="pen-tool" class="mx-auto size-8 text-merek" />
                    <p class="mt-4 text-white/70">Belum ada tulisan{{ $kategori ? ' di kategori ini' : '' }}.</p>
                    <a href="{{ route('saya.tulisan.create') }}" class="tombol-kedua mt-6">Tulis yang pertama</a>
                </div>
            @else
                <h2 class="sr-only">Daftar tulisan</h2>
                <ul class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($daftar as $artikelItem)
                        <li>@include('blog.kartu', ['artikelItem' => $artikelItem])</li>
                    @endforeach
                </ul>
                {{ $daftar->links() }}
            @endif
        </div>
    </section>
@endsection
