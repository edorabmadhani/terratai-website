@extends('layouts.saya')

@section('title', $jabatan->label().' | '.$situs->nama_pendek)

@section('isi-saya')
    <div class="mx-auto max-w-2xl">
        <p class="label-mono">Kepengurusan {{ $jabatan->periode->nama }}</p>
        <h1 class="mt-3 text-3xl sm:text-4xl">{{ $jabatan->label() }}</h1>
        <p class="mt-2 text-sm text-white/70">
            Periode {{ $jabatan->periode->mulai->translatedFormat('j M Y') }} – {{ $jabatan->periode->selesai->translatedFormat('j M Y') }}@if ($jabatan->pengundang) · diundang oleh {{ $jabatan->pengundang->nama }}@endif
        </p>

        <div class="panel-kaca mt-8 p-6 sm:p-8">
            <span @class(['status', 'status--kuning' => $jabatan->menunggu(), 'status--hijau' => $jabatan->status === 'aktif', 'status--merah' => ! $jabatan->menunggu() && $jabatan->status !== 'aktif'])>{{ $jabatan->statusLabel() }}</span>

            @if ($tugas = \App\Support\PanduanPengurus::tugas($jabatan->jabatan))
                <h2 class="mt-6 text-lg">Tugas {{ $jabatan->label() }}</h2>
                <ul class="mt-3 space-y-2 text-sm">
                    @foreach ($tugas as $t)
                        <li class="flex items-start gap-3 text-white/75"><x-ikon nama="chevron-right" class="mt-0.5 size-4 shrink-0 text-merek" />{{ $t }}</li>
                    @endforeach
                </ul>
            @endif

            <h2 class="mt-6 text-lg">Hak di panel pengurus</h2>
            <ul class="mt-3 space-y-2 text-sm">
                @foreach ($hak as $namaHak)
                    <li class="flex items-start gap-3 text-white/75"><x-ikon nama="check" class="mt-0.5 size-4 text-merek" />{{ \App\Models\JabatanPengurus::KETERANGAN_HAK[$namaHak] ?? $namaHak }}</li>
                @endforeach
            </ul>

            @if ($jabatan->menunggu())
                <form method="POST" action="{{ route('saya.kepengurusan.terima', $jabatan) }}" class="mt-8 space-y-4">
                    @csrf
                    <label class="flex items-start gap-3 text-sm text-white/80">
                        <input type="checkbox" name="tampil_publik" value="1" class="mt-1">
                        <span>Saya setuju <strong>nama dan nomor WhatsApp saya</strong>@if (auth()->user()->wa) ({{ '0'.substr(auth()->user()->wa, 2) }})@endif ditampilkan di halaman utama sebagai kontak pengurus. Bisa dimatikan kapan saja dari halaman ini.</span>
                    </label>
                    <p class="text-xs text-white/70">Nomor yang tampil di internet bisa disalin siapa saja, termasuk bot. Nomor diambil dari profilmu; ganti di <a href="{{ route('saya.profil') }}" class="tautan">Profil & privasi</a> bila ingin memakai nomor lain.</p>
                    <div class="flex flex-wrap gap-3">
                        <button type="submit" class="tombol-utama">Terima jabatan</button>
                    </div>
                </form>
                <form method="POST" action="{{ route('saya.kepengurusan.tolak', $jabatan) }}" class="mt-3" data-konfirmasi="Tolak undangan {{ $jabatan->label() }}?">
                    @csrf
                    <button type="submit" class="text-sm text-white/70 hover:text-red-300">Tolak undangan</button>
                </form>
            @elseif ($jabatan->status === 'aktif')
                <div class="mt-8 flex flex-col gap-4 border-t border-garis pt-6 sm:flex-row sm:items-center sm:justify-between">
                    <p class="text-sm text-white/70">{{ $jabatan->setuju_tampil_at ? 'Nama dan nomormu tampil di halaman utama.' : 'Nama dan nomormu tidak tampil di halaman utama.' }}</p>
                    <form method="POST" action="{{ route('saya.kepengurusan.tampil', $jabatan) }}">
                        @csrf @method('PATCH')
                        <input type="hidden" name="tampil_publik" value="{{ $jabatan->setuju_tampil_at ? 0 : 1 }}">
                        <button type="submit" class="tombol-kecil">{{ $jabatan->setuju_tampil_at ? 'Sembunyikan dari halaman utama' : 'Tampilkan di halaman utama' }}</button>
                    </form>
                </div>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('admin.dasbor') }}" class="tombol-utama">Buka panel pengurus</a>
                    <a href="{{ route('admin.panduan') }}" class="tombol-kecil"><x-ikon nama="book-open" class="size-4" />Panduan pengurus</a>
                </div>
                <form method="POST" action="{{ route('saya.kepengurusan.mundur', $jabatan) }}" class="mt-8 flex flex-wrap items-center gap-2 border-t border-garis pt-6" data-konfirmasi="Mundur dari {{ $jabatan->label() }}? Hak panelmu langsung dicabut.">
                    @csrf
                    <label class="sr-only" for="alasan-mundur">Alasan (opsional)</label>
                    <input id="alasan-mundur" name="alasan" class="input !w-auto grow text-sm" maxlength="200" placeholder="Alasan mundur (opsional)">
                    <button type="submit" class="text-sm text-white/70 hover:text-red-300">Mundur dari jabatan</button>
                </form>
            @endif
        </div>
    </div>
@endsection
