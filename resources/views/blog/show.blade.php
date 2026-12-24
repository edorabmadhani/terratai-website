@extends('layouts.app')

@section('title', \Illuminate\Support\Str::limit($artikel->judul, 58, ''))
@section('deskripsi', (string) $artikel->ringkasan)
@if ($ogFoto = \App\Services\PemrosesFoto::og($artikel->foto_sampul))
    @section('og_gambar', $ogFoto)
@endif
@section('og_tipe', 'article')

@if (isset($pratinjau))
    @section('robots', 'noindex, nofollow')
@else
    @push('jsonld')
        <script type="application/ld+json">{!! \App\Support\Seo::json(\App\Support\Seo::artikel($artikel, $situs)) !!}</script>
    @endpush
@endif

@section('isi')
    <article class="relative isolate overflow-hidden pb-24 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-3xl px-4 sm:px-6">
            @isset($pratinjau)
                <div class="mb-8 rounded-xl border border-amber-300/40 bg-amber-300/10 p-4 text-sm text-amber-100" role="status">
                    <p class="font-medium text-white">Pratinjau · {{ $pratinjau['status'] }}</p>
                    <p class="mt-1">Belum tampil untuk publik. Seperti inilah tulisan ini akan terlihat setelah terbit.@if ($pratinjau['dariForm']) Isinya diambil dari form yang belum disimpan.@endif</p>
                    @if ($pratinjau['fotoBaru'])
                        <p class="mt-1">Foto sampul baru baru terlihat setelah tulisan disimpan.</p>
                    @endif
                    <p class="mt-3">
                        @if ($pratinjau['dariForm'])
                            Tutup tab ini untuk kembali ke form.
                        @elseif ($pratinjau['urlUbah'])
                            <a href="{{ $pratinjau['urlUbah'] }}" class="tombol-kecil">Kembali ubah tulisan</a>
                        @endif
                    </p>
                </div>
            @endisset
            <nav aria-label="Remah roti" class="text-xs text-white/70">
                <a href="{{ route('blog.index') }}" class="hover:text-white">Blog</a>
                @if ($artikel->kategori)
                    / <a href="{{ route('blog.index', ['kategori' => $artikel->kategori]) }}" class="hover:text-white">{{ \App\Support\Minat::semua()[$artikel->kategori]['singkat'] }}</a>
                @endif
            </nav>
            <h1 class="judul-bagian mt-5">{{ $artikel->judul }}</h1>
            <div class="mt-6 flex items-center gap-3 text-sm text-white/70">
                @if ($artikel->penulis)
                    @include('partials.avatar', ['orang' => $artikel->penulis, 'ukuran' => 'size-9 text-sm', 'px' => 36, 'publik' => true])
                    @if ($artikel->penulis->urlProfil())
                        <a href="{{ $artikel->penulis->urlProfil() }}" class="text-white hover:text-sky-200">{{ $artikel->penulis->namaPublik() }}</a>
                    @else
                        <span class="text-white">{{ $artikel->penulis->namaPublik() }}</span>
                    @endif
                    <span>·</span>
                @endif
                <time datetime="{{ $artikel->terbit_at->toAtomString() }}">{{ $artikel->terbit_at->translatedFormat('j F Y') }}</time>
            </div>
            @if ($artikel->foto_sampul)
                <img src="{{ $artikel->foto_sampul }}" alt="{{ $artikel->judul }}" width="1200" height="675" fetchpriority="high" class="mt-10 aspect-video w-full rounded-2xl border border-white/10 object-cover">
            @else
                @include('blog.sampul-bawaan', ['kelas' => 'mt-10 rounded-2xl border border-white/10'])
            @endif
            <p class="mt-10 text-lg leading-relaxed text-white/70">{{ $artikel->ringkasan }}</p>
            <div class="isi-teks mt-8">{!! \App\Support\TeksRingan::html($artikel->isi) !!}</div>
            @if ($artikel->acara)
                <a href="{{ $artikel->acara->url() }}" class="panel-kaca panel-kaca-hover mt-12 flex items-center gap-4 p-5">
                    <x-ikon nama="calendar-days" class="size-5 text-merek" />
                    <span><span class="block text-xs text-white/70">Rekap dari acara</span><span class="text-white">{{ $artikel->acara->judul }}</span></span>
                </a>
            @endif
            @unless (isset($pratinjau))
                @include('partials.bagikan', [
                    'judulBagikan' => 'Bagikan tulisan ini',
                    'url' => $artikel->url(),
                    'judul' => $artikel->judul,
                    'teks' => $artikel->judul."\n\n".$artikel->ringkasan."\n\nBaca selengkapnya:",
                ])
                @include('partials.komentar', ['objek' => $artikel, 'komentarDaftar' => $komentarDaftar])
            @endunless
        </div>
        @if ($terkait->isNotEmpty())
            <section class="mx-auto mt-20 max-w-6xl px-4 sm:px-6" aria-labelledby="judul-terkait">
                <h2 id="judul-terkait" class="text-2xl">Tulisan lain</h2>
                <ul class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-3">
                    @foreach ($terkait as $artikelItem)
                        <li>@include('blog.kartu', ['artikelItem' => $artikelItem])</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </article>
@endsection
