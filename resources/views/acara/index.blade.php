@extends('layouts.app')

@section('title', 'Acara & Meetup AI | '.$situs->nama_pendek)
@section('deskripsi', 'Jadwal meetup, kelas online, dan workshop AI dari '.$situs->nama_komunitas.'. Lihat acara mendatang, harga, sisa kuota, dan arsip acara yang sudah lewat.')

@section('isi')
    <section class="relative isolate overflow-hidden pb-10 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <p class="label-mono">Acara</p>
            <h1 class="judul-bagian mt-3">Meetup, kelas, dan workshop</h1>
            <p class="mt-5 max-w-2xl leading-relaxed text-white/70">Semua kegiatan {{ $situs->nama_komunitas }}. Acara gratis dan berbayar ditandai di tiap kartu.</p>
        </div>
    </section>

    <section class="pb-16" aria-labelledby="judul-mendatang">
        <div class="mx-auto max-w-6xl px-4 sm:px-6">
            <h2 id="judul-mendatang" class="text-2xl">Mendatang</h2>
            @if ($mendatang->isEmpty())
                <div class="panel-kaca mt-6 p-8 text-center">
                    <x-ikon nama="calendar" class="mx-auto size-8 text-merek" />
                    <p class="mt-4 text-white/70">Belum ada acara terjadwal.</p>
                    <p class="mt-1 text-sm text-white/70">Gabung jadi anggota agar dapat kabar saat acara baru dibuka.</p>
                    <a href="{{ route('gabung') }}" class="tombol-kedua mt-6">Gabung Gratis</a>
                </div>
            @else
                <ul class="mt-6 grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-3">
                    @foreach ($mendatang as $acaraItem)
                        <li>@include('acara.kartu', ['acaraItem' => $acaraItem])</li>
                    @endforeach
                </ul>
            @endif
        </div>
    </section>

    @if ($arsip->isNotEmpty())
        <section class="pb-24" aria-labelledby="judul-arsip">
            <div class="mx-auto max-w-6xl px-4 sm:px-6">
                <h2 id="judul-arsip" class="text-2xl">Sudah terlaksana</h2>
                <ul class="mt-6 divide-y divide-white/[0.06] rounded-2xl border border-white/[0.06]">
                    @foreach ($arsip as $acaraItem)
                        <li>
                            <a href="{{ $acaraItem->url() }}" class="flex flex-col gap-1 px-5 py-4 transition-colors hover:bg-white/[0.03] sm:flex-row sm:items-center sm:gap-6">
                                <span class="w-36 shrink-0 text-xs text-white/70">{{ $acaraItem->mulai_at->translatedFormat('j M Y') }}</span>
                                <span class="flex-1 text-white/80">{{ $acaraItem->judul }}</span>
                                @if ($acaraItem->jumlahPesertaPublik() > 0)
                                    <span class="inline-flex items-center gap-1.5 text-xs text-white/70"><x-ikon nama="users-round" class="size-3.5" />{{ $acaraItem->jumlahPesertaPublik() }} {{ $acaraItem->pakaiHitunganHadir() ? 'hadir' : 'peserta' }}</span>
                                @endif
                                <span class="text-xs text-white/70">{{ $acaraItem->formatLabel() }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        </section>
    @endif
@endsection
