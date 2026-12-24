@extends('layouts.app')

@section('title', \Illuminate\Support\Str::limit($karya->judul, 44, '').' | Karya '.$situs->nama_pendek)
@section('deskripsi', \Illuminate\Support\Str::limit($karya->ringkasan.' Karya anggota '.$situs->nama_komunitas.'.', 158))
@if ($ogFoto = \App\Services\PemrosesFoto::og($karya->foto))
    @section('og_gambar', $ogFoto)
@endif

@section('isi')
    <article class="relative isolate overflow-hidden pb-24 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            <a href="{{ route('karya.index') }}" class="inline-flex items-center gap-1.5 text-sm text-white/70 hover:text-white"><x-ikon nama="chevron-right" class="size-4 rotate-180" />Semua karya</a>
            @if ($karya->kategori)
                <p class="mt-6"><span class="status status--biru">{{ \App\Support\Minat::label($karya->kategori) }}</span></p>
            @endif
            <h1 class="judul-bagian mt-4">{{ $karya->judul }}</h1>
            <p class="mt-5 text-lg leading-relaxed text-white/70">{{ $karya->ringkasan }}</p>
            <div class="mt-6 flex flex-wrap items-center gap-4">
                <div class="flex items-center gap-3 text-sm">
                    @include('partials.avatar', ['orang' => $karya->pembuat, 'ukuran' => 'size-9 text-sm', 'px' => 36, 'publik' => true])
                    @if ($karya->pembuat?->urlProfil())
                        <a href="{{ $karya->pembuat->urlProfil() }}" class="text-white hover:text-sky-200">{{ $karya->pembuat->namaPublik() }}</a>
                    @else
                        <span class="text-white">{{ $karya->pembuat?->namaPublik() }}</span>
                    @endif
                </div>
                @if ($karya->tautan)
                    <a href="{{ $karya->tautan }}" class="tombol-utama" rel="noopener nofollow ugc" target="_blank"><x-ikon nama="globe" class="size-4" />Lihat karya</a>
                @endif
            </div>
            {{-- Kelola: pemilik lewat menu Karya saya (ubahan ditinjau ulang), pengurus lewat panel moderasi --}}
            @auth
                @php
                    $milikSendiri = auth()->user()->can('ubah-karya', $karya);
                    $pengurusKonten = auth()->user()->can('kelola-konten');
                @endphp
                @if ($milikSendiri || $pengurusKonten)
                    <div class="mt-6 flex flex-wrap items-center gap-2 rounded-xl border border-white/10 bg-white/[0.03] p-3 text-sm">
                        <span class="mr-auto text-white/70">{{ $milikSendiri ? 'Karyamu' : 'Pengurus' }}</span>
                        <a href="{{ $milikSendiri ? route('saya.karya.edit', $karya) : route('admin.karya.edit', $karya) }}" class="tombol-kecil">Ubah</a>
                        <form method="POST" action="{{ $milikSendiri ? route('saya.karya.destroy', $karya) : route('admin.karya.destroy', $karya) }}" data-konfirmasi="Hapus karya ini? Karya hilang dari etalase dan fotonya ikut terhapus.">
                            @csrf @method('DELETE')
                            <button type="submit" class="tombol-kecil !border-red-400/35 !bg-red-400/10 !text-red-200 hover:!bg-red-400/20">Hapus</button>
                        </form>
                    </div>
                    @if ($milikSendiri)
                        <p class="mt-2 text-xs text-white/70">Setelah diubah, karya ditinjau ulang pengurus sebelum tayang lagi.</p>
                    @endif
                @endif
            @endauth
            @if ($karya->foto)
                <img src="{{ $karya->foto }}" alt="{{ $karya->judul }}" width="1200" height="750" fetchpriority="high" class="mt-10 w-full rounded-2xl border border-white/10">
            @endif
            @if ($karya->deskripsi)
                <div class="isi-teks mt-10">{!! \App\Support\TeksRingan::html($karya->deskripsi) !!}</div>
            @endif
            @include('partials.komentar', ['objek' => $karya, 'komentarDaftar' => $komentarDaftar])
        </div>
        @if ($lainnya->isNotEmpty())
            <section class="mx-auto mt-20 max-w-6xl px-4 sm:px-6" aria-labelledby="judul-lainnya">
                <h2 id="judul-lainnya" class="text-2xl">Karya lain dari {{ \Illuminate\Support\Str::before($karya->pembuat?->nama, ' ') }}</h2>
                <ul class="mt-6 grid grid-cols-1 gap-5 md:grid-cols-3">
                    @foreach ($lainnya as $karyaItem)
                        <li>@include('karya.kartu', ['karyaItem' => $karyaItem])</li>
                    @endforeach
                </ul>
            </section>
        @endif
    </article>
@endsection
