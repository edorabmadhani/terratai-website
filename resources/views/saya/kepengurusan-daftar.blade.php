@extends('layouts.saya')

@section('title', 'Kepengurusan | '.$situs->nama_pendek)

@section('isi-saya')
    <h1 class="text-3xl sm:text-4xl">Kepengurusan</h1>
    <p class="mt-2 text-sm text-white/70">Undangan, jabatan aktif, dan riwayat jabatanmu. <a href="{{ route('pengurus') }}" class="tautan">Lihat struktur pengurus</a>.</p>

    <ul class="mt-8 space-y-3">
        @forelse ($daftar as $jabatanItem)
            <li>
                <a href="{{ route('saya.kepengurusan.show', $jabatanItem) }}" class="panel-kaca flex flex-col gap-2 p-5 hover:border-merek/40 sm:flex-row sm:items-center sm:justify-between">
                    <span>
                        <strong class="text-white">{{ $jabatanItem->label() }}</strong>
                        <span class="block text-sm text-white/70">Periode {{ $jabatanItem->periode->nama }}@if ($jabatanItem->status === 'aktif') · {{ $jabatanItem->setuju_tampil_at ? 'tampil di halaman utama' : 'tidak tampil di halaman utama' }}@endif</span>
                    </span>
                    <span @class(['status shrink-0', 'status--hijau' => $jabatanItem->status === 'aktif', 'status--kuning' => $jabatanItem->menunggu()])>{{ $jabatanItem->statusLabel() }}</span>
                </a>
            </li>
        @empty
            <li class="panel-kaca p-8 text-center text-white/70">Belum ada undangan atau jabatan.</li>
        @endforelse
    </ul>
@endsection
