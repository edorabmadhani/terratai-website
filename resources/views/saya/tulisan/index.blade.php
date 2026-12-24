@extends('layouts.saya')

@section('title', 'Tulisan saya | '.$situs->nama_pendek)

@section('isi-saya')
    <div class="mb-8 flex items-center justify-between gap-4">
        <h1 class="text-3xl">Tulisan saya</h1>
        <a href="{{ route('saya.tulisan.create') }}" class="tombol-utama"><x-ikon nama="pen-tool" class="size-4" />Tulis</a>
    </div>
    @forelse ($daftar as $t)
        <article class="panel-kaca mb-4 flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span @class(['status', 'status--hijau' => $t->status === 'terbit', 'status--kuning' => $t->status === 'menunggu', 'status--merah' => $t->status === 'ditolak'])>{{ $t->statusLabel() }}</span>
                    <span class="tabular-nums text-xs text-white/70">{{ $t->updated_at->translatedFormat('j M Y') }}</span>
                </div>
                <p class="mt-2 text-white">{{ $t->judul }}</p>
                @if ($t->status === 'ditolak' && $t->catatan_moderasi)
                    <p class="mt-1 text-sm text-red-200">Catatan pengurus: {{ $t->catatan_moderasi }}</p>
                @endif
            </div>
            <div class="flex shrink-0 gap-2">
                @if ($t->sudahTerbit())
                    <a href="{{ $t->url() }}" class="tombol-kecil">Baca</a>
                @else
                    <a href="{{ route('saya.tulisan.pratinjau', $t) }}" class="tombol-kecil">Pratinjau</a>
                    <a href="{{ route('saya.tulisan.edit', $t) }}" class="tombol-kecil">Ubah</a>
                    <form method="POST" action="{{ route('saya.tulisan.destroy', $t) }}" data-konfirmasi="Hapus tulisan ini?">
                        @csrf @method('DELETE')
                        <button type="submit" class="tombol-bahaya">Hapus</button>
                    </form>
                @endif
            </div>
        </article>
    @empty
        <div class="panel-kaca p-8 text-center text-white/70">Punya tips, tutorial, atau catatan dari meetup? Tulis di blog komunitas.</div>
    @endforelse
@endsection
