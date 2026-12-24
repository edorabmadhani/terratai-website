@extends('layouts.app')

@section('title', 'Program Belajar AI | '.$situs->nama_pendek)
@section('deskripsi', 'Program tetap '.$situs->nama_komunitas.': untuk siapa, bentuk kegiatannya, dan apa yang didapat peserta.')

@section('isi')
    <div class="mx-auto max-w-6xl px-4 pb-20 pt-28 sm:px-6">
        <div class="max-w-2xl">
            <h1 class="judul-bagian">Program {{ $situs->nama_pendek }}</h1>
            <p class="mt-5 text-lg leading-relaxed text-white/75">Pilih cara belajar yang cocok untukmu. Jadwal tiap kegiatan ada di halaman <a href="{{ route('acara.index') }}" class="tautan">Acara</a>.</p>
        </div>

        <div class="mt-12">
            @forelse ($daftar as $programItem)
                <section class="grid gap-x-12 gap-y-6 border-t border-white/15 py-10 lg:grid-cols-[1.25fr_1fr]" aria-labelledby="program-{{ $programItem->id }}">
                    <div class="flex gap-5">
                        <x-ikon :nama="$programItem->ikon" class="mt-1 size-7 shrink-0 text-aksen" />
                        <div>
                            <div class="flex flex-wrap items-center gap-3">
                                <h2 id="program-{{ $programItem->id }}" class="text-2xl"><a href="{{ $programItem->url() }}" class="hover:text-merek">{{ $programItem->nama }}</a></h2>
                                @include('program.status')
                            </div>
                            <p class="mt-3 leading-relaxed text-white/75">{{ $programItem->ringkasan }}</p>
                            <a href="{{ $programItem->url() }}" class="tautan mt-3 inline-flex min-h-11 items-center font-semibold" aria-label="Lihat {{ $programItem->nama }}">Lihat program</a>
                        </div>
                    </div>
                    <div>
                        @include('program.rincian')
                        @foreach ($programItem->acara as $acaraItem)
                            <p class="mt-4 border-t border-white/15 pt-4 text-white/75">Terdekat: <a href="{{ $acaraItem->url() }}" class="tautan">{{ $acaraItem->judul }}</a>, {{ $acaraItem->mulai_at->translatedFormat('j F Y') }}</p>
                        @endforeach
                    </div>
                </section>
            @empty
                <div class="border-t border-white/15 py-10">
                    <p class="text-lg text-white/75">Programnya sedang disusun. Sementara itu, lihat jadwal acara yang sudah dibuka.</p>
                    <a href="{{ route('acara.index') }}" class="tombol-kedua mt-6">Lihat acara</a>
                </div>
            @endforelse
        </div>
    </div>
@endsection
