@extends('layouts.saya')

@section('title', 'Voting | '.$situs->nama_pendek)

@section('isi-saya')
    <h1 class="text-3xl">Voting anggota</h1>
    <p class="mt-2 text-sm text-white/70">Suara anggota untuk menentukan topik, jadwal, dan kegiatan komunitas. Hasil hanya terlihat oleh anggota.</p>

    <h2 class="mt-10 text-xl">Sedang dibuka</h2>
    @forelse ($dibuka as $v)
        <a href="{{ $v->url() }}" class="panel-kaca panel-kaca-hover mt-4 flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
            <span class="min-w-0">
                <span class="block text-white">{{ $v->judul }}</span>
                <span class="mt-1 block text-sm text-white/70">Ditutup {{ $v->selesai_at->translatedFormat('j M Y H.i') }} WIB · {{ $v->pemilih_count }} sudah memilih</span>
            </span>
            @if ($v->sudah_memilih)
                <span class="status status--hijau shrink-0">Sudah memilih</span>
            @else
                <span class="tombol-utama shrink-0">Pilih sekarang</span>
            @endif
        </a>
    @empty
        <div class="panel-kaca mt-4 p-6 text-center text-white/70">Belum ada voting yang dibuka.</div>
    @endforelse

    @if ($selesai->isNotEmpty())
        <h2 class="mt-12 text-xl">Sudah selesai</h2>
        <ul class="mt-4 divide-y divide-white/[0.06] rounded-2xl border border-white/[0.06]">
            @foreach ($selesai as $v)
                <li>
                    <a href="{{ $v->url() }}" class="flex flex-col gap-1 px-5 py-4 hover:bg-white/[0.03] sm:flex-row sm:items-center sm:justify-between">
                        <span class="text-white/85">{{ $v->judul }}</span>
                        <span class="tabular-nums text-xs text-white/70">{{ $v->selesai_at->translatedFormat('j M Y') }} · {{ $v->pemilih_count }} pemilih</span>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
