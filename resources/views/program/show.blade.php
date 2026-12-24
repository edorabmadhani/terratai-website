@extends('layouts.app')

@section('title', $program->nama.' | '.$situs->nama_pendek)
@section('deskripsi', $program->ringkasan)

@section('isi')
    <div class="mx-auto max-w-6xl px-4 pb-20 pt-28 sm:px-6">
        <a href="{{ route('program.index') }}" class="tautan inline-flex min-h-11 items-center">Semua program</a>
        <div class="mt-4 grid gap-10 lg:grid-cols-[1.5fr_1fr] lg:gap-16">
            <div>
                <h1 class="judul-bagian">{{ $program->nama }}</h1>
                <div class="mt-4">@include('program.status', ['programItem' => $program])</div>
                <p class="mt-5 text-lg leading-relaxed text-white/75">{{ $program->ringkasan }}</p>
                @if ($program->deskripsi)
                    <div class="isi-teks mt-8">{!! \App\Support\TeksRingan::html($program->deskripsi) !!}</div>
                @endif
            </div>
            <aside class="pita self-start rounded-2xl p-6" aria-label="Ringkasan program">
                @include('program.rincian', ['programItem' => $program])
                @if ($program->ajakan === 'kemitraan')
                    <a href="{{ route('kemitraan') }}" class="tombol-beam mt-6">Undang {{ $situs->nama_pendek }}</a>
                @elseif ($acaraMendatang->isEmpty())
                    <p class="mt-6 text-white/75">Belum ada jadwal. Anggota mendapat kabar saat acara baru dibuka.</p>
                    @guest<a href="{{ route('gabung') }}" class="tombol-beam mt-4">Gabung Gratis</a>@endguest
                @endif
            </aside>
        </div>

        @if ($acaraMendatang->isNotEmpty())
            <section class="mt-16" aria-labelledby="judul-jadwal">
                <h2 id="judul-jadwal" class="judul-bagian">Jadwal berikutnya</h2>
                <ul class="mt-8 grid grid-cols-1 gap-5 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($acaraMendatang as $acaraItem)
                        <li>@include('acara.kartu', ['acaraItem' => $acaraItem])</li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($acaraSelesai->isNotEmpty())
            <section class="mt-16" aria-labelledby="judul-selesai">
                <h2 id="judul-selesai" class="judul-bagian">Sudah terlaksana</h2>
                <ul class="mt-6">
                    @foreach ($acaraSelesai as $acaraItem)
                        <li class="border-t border-white/15">
                            <a href="{{ $acaraItem->url() }}" class="flex flex-col gap-1 py-4 hover:text-merek sm:flex-row sm:gap-6">
                                <span class="w-36 shrink-0 text-white/70">{{ $acaraItem->mulai_at->translatedFormat('j M Y') }}</span>
                                <span class="flex-1">{{ $acaraItem->judul }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </section>
        @endif

        @if ($fotoKegiatan->isNotEmpty())
            <section class="mt-16" aria-labelledby="judul-foto">
                <h2 id="judul-foto" class="judul-bagian">Foto kegiatan</h2>
                <ul class="mt-8 grid grid-cols-2 gap-3 md:grid-cols-3">
                    @foreach ($fotoKegiatan as $fotoItem)
                        <li><a href="{{ $fotoItem->acara->url() }}"><img src="{{ $fotoItem->mini }}" alt="Foto {{ $fotoItem->acara->judul }}" loading="lazy" class="aspect-[4/3] w-full rounded-xl object-cover"></a></li>
                    @endforeach
                </ul>
            </section>
        @endif
    </div>
@endsection
