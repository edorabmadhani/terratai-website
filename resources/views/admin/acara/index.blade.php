@extends('layouts.admin')

@section('title', 'Acara')

@section('isi')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">Acara</h1>
        <a href="{{ route('admin.acara.create') }}" class="tombol-utama"><x-ikon nama="calendar" class="size-4" />Acara baru</a>
    </div>
    <nav class="mt-6 flex flex-wrap gap-2" aria-label="Saring acara">
        @foreach (['mendatang' => 'Mendatang', 'selesai' => 'Selesai', 'draf' => 'Draf', 'batal' => 'Dibatalkan'] as $nilaiF => $labelF)
            <a href="{{ route('admin.acara.index', ['status' => $nilaiF]) }}" @class(['tombol-kecil', '!border-merek/50 !bg-merek/10' => $filter === $nilaiF])>{{ $labelF }}</a>
        @endforeach
    </nav>
    <div class="panel-kaca mt-6 overflow-x-auto">
        <table class="tabel">
            <thead><tr><th>Acara</th><th>Waktu</th><th>Harga</th><th>Peserta</th><th class="text-right">Aksi</th></tr></thead>
            <tbody>
                @forelse ($daftar as $a)
                    <tr>
                        <td><p class="text-white">{{ $a->judul }}</p><p class="text-xs text-white/70">{{ $a->formatLabel() }}{{ $a->sertifikat_aktif ? ' · bersertifikat' : '' }}</p></td>
                        <td class="whitespace-nowrap">{{ $a->mulai_at->translatedFormat('j M Y H.i') }}</td>
                        <td class="whitespace-nowrap">{{ $a->hargaLabel() }}</td>
                        <td class="whitespace-nowrap">{{ $a->kursi_terpakai }}{{ $a->kuota ? ' / '.$a->kuota : '' }}@if ($a->daftar_tunggu) <span class="text-xs text-amber-200">+{{ $a->daftar_tunggu }} tunggu</span>@endif</td>
                        <td class="whitespace-nowrap text-right">
                            <a href="{{ route('admin.peserta.index', $a) }}" class="tombol-kecil">Peserta</a>
                            <a href="{{ route('admin.acara.foto', $a) }}" class="tombol-kecil">Foto</a>
                            <a href="{{ route('admin.acara.edit', $a) }}" class="tombol-kecil">Ubah</a>
                            @if ($a->status !== 'draf')<a href="{{ $a->url() }}" class="tombol-kecil" target="_blank">Lihat</a>@endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="5" class="py-8 text-center text-white/70">Tidak ada acara di daftar ini.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $daftar->links() }}
@endsection
