@extends('layouts.saya')

@section('title', 'Karya saya | '.$situs->nama_pendek)

@section('isi-saya')
    <div class="mb-8 flex items-center justify-between gap-4">
        <h1 class="text-3xl">Karya saya</h1>
        <a href="{{ route('saya.karya.create') }}" class="tombol-utama"><x-ikon nama="upload" class="size-4" />Tambah karya</a>
    </div>
    @forelse ($daftar as $k)
        <article class="panel-kaca mb-4 flex flex-col gap-4 p-5 sm:flex-row sm:items-center">
            @if ($k->foto)
                <img src="{{ $k->foto }}" alt="" width="120" height="80" class="h-20 w-full rounded-lg object-cover sm:w-32" loading="lazy">
            @endif
            <div class="min-w-0 flex-1">
                <div class="flex flex-wrap items-center gap-2">
                    <span @class(['status', 'status--hijau' => $k->status === 'tayang', 'status--kuning' => $k->status === 'menunggu', 'status--merah' => $k->status === 'ditolak'])>{{ $k->statusLabel() }}</span>
                    <span class="tabular-nums text-xs text-white/70">{{ $k->updated_at->translatedFormat('j M Y') }}</span>
                </div>
                <p class="mt-2 text-white">{{ $k->judul }}</p>
                @if ($k->status === 'ditolak' && $k->catatan_moderasi)
                    <p class="mt-1 text-sm text-red-200">Catatan pengurus: {{ $k->catatan_moderasi }}</p>
                @endif
            </div>
            <div class="flex shrink-0 gap-2">
                @if ($k->status === 'tayang')<a href="{{ $k->url() }}" class="tombol-kecil">Lihat</a>@endif
                <a href="{{ route('saya.karya.edit', $k) }}" class="tombol-kecil">Ubah</a>
                <form method="POST" action="{{ route('saya.karya.destroy', $k) }}" data-konfirmasi="Hapus karya ini?">
                    @csrf @method('DELETE')
                    <button type="submit" class="tombol-bahaya">Hapus</button>
                </form>
            </div>
        </article>
    @empty
        <div class="panel-kaca p-8 text-center text-white/70">Belum ada karya. Bikin chatbot, poster AI, otomasi, atau aplikasi kecil? Pamerkan di sini.</div>
    @endforelse
@endsection
