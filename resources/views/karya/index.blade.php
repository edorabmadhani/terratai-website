@extends('layouts.app')

@section('title', ($kategori ? \App\Support\Minat::semua()[$kategori]['singkat'].' — ' : '').'Karya AI Anggota | '.$situs->nama_pendek)
@section('deskripsi', $kategori
    ? 'Karya AI anggota '.$situs->nama_komunitas.' di kategori '.\App\Support\Minat::label($kategori).'. Lihat hasilnya dan kenali pembuatnya.'
    : 'Etalase karya AI anggota '.$situs->nama_komunitas.': chatbot, otomasi, desain, video, dan aplikasi buatan anggota dari berbagai daerah.')
@if ($kategori && $daftar->isEmpty())
    @section('robots', 'noindex, follow')
@endif
@section('canonical', $daftar->currentPage() > 1 ? $daftar->url($daftar->currentPage()) : ($kategori ? route('karya.index', ['kategori' => $kategori]) : route('karya.index')))

@section('isi')
    <section class="relative isolate overflow-hidden pb-10 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <p class="label-mono">Karya</p>
            <h1 class="judul-bagian mt-3">Hasil ngoprek anggota</h1>
            <p class="mt-5 max-w-2xl leading-relaxed text-white/70">Chatbot, otomasi, desain, video, dan aplikasi kecil buatan anggota komunitas.</p>
            <div class="mt-8 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
                <nav class="-mx-4 overflow-x-auto px-4 sm:mx-0 sm:px-0" aria-label="Kategori">
                    <ul class="flex gap-2">
                        <li><a href="{{ route('karya.index') }}" @class(['tombol-kecil whitespace-nowrap', '!border-merek/50 !bg-merek/10' => ! $kategori])>Semua</a></li>
                        @foreach (\App\Support\Minat::semua() as $slugKat => $kat)
                            <li><a href="{{ route('karya.index', ['kategori' => $slugKat]) }}" @class(['tombol-kecil whitespace-nowrap', '!border-merek/50 !bg-merek/10' => $kategori === $slugKat])>{{ $kat['singkat'] }}</a></li>
                        @endforeach
                    </ul>
                </nav>
            </div>
        </div>
    </section>
    <section class="pb-24">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            @if ($daftar->isEmpty())
                <div class="panel-kaca p-10 text-center">
                    <x-ikon nama="rocket" class="mx-auto size-8 text-merek" />
                    <p class="mt-4 text-white/70">Belum ada karya{{ $kategori ? ' di kategori ini' : '' }}.</p>
                    <a href="{{ route('saya.karya.create') }}" class="tombol-kedua mt-6">Pamerkan karyamu</a>
                </div>
            @else
                <h2 class="sr-only">Daftar karya</h2>
                <ul class="grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($daftar as $karyaItem)
                        <li>@include('karya.kartu', ['karyaItem' => $karyaItem])</li>
                    @endforeach
                </ul>
                {{ $daftar->links() }}
            @endif
        </div>
    </section>
@endsection
