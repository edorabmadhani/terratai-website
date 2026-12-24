@extends('layouts.admin')

@section('title', 'Peserta '.$acara->judul)

@section('isi')
    <a href="{{ route('admin.acara.index') }}" class="text-sm text-white/70 hover:text-white">← Semua acara</a>
    <div class="mt-3 flex flex-wrap items-start justify-between gap-4">
        <div>
            <h1 class="text-3xl">{{ $acara->judul }}</h1>
            <p class="mt-1 text-sm text-white/70">{{ $acara->waktuLabel() }} · {{ $acara->hargaLabel() }} · {{ $acara->formatLabel() }}</p>
        </div>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('admin.acara.edit', $acara) }}" class="tombol-kecil">Ubah acara</a>
            <a href="{{ route('admin.acara.foto', $acara) }}" class="tombol-kecil"><x-ikon nama="image" class="size-4" />Foto kegiatan</a>
            @can('ekspor-data')<a href="{{ route('admin.peserta.ekspor', $acara) }}" class="tombol-kecil"><x-ikon nama="file-text" class="size-4" />Ekspor CSV</a>@endcan
            <a href="{{ route('admin.email.index', ['sasaran' => 'acara', 'acara_id' => $acara->id]) }}" class="tombol-kecil"><x-ikon nama="mail" class="size-4" />Email peserta</a>
        </div>
    </div>

    @php
        $hitung = $peserta->countBy('status');
        $hadir = $peserta->whereNotNull('hadir_at')->count();
    @endphp
    <ul class="mt-8 grid grid-cols-2 gap-3 md:grid-cols-4 xl:grid-cols-6">
        <li class="tile-metrik"><p class="angka-metrik">{{ $hitung['terdaftar'] ?? 0 }}</p><p class="mt-2 text-xs text-white/70">Terdaftar{{ $acara->kuota ? ' / '.$acara->kuota : '' }}</p></li>
        <li class="tile-metrik"><p class="angka-metrik">{{ $hadir }}</p><p class="mt-2 text-xs text-white/70">Hadir</p></li>
        <li class="tile-metrik"><p class="angka-metrik">{{ $hitung['daftar_tunggu'] ?? 0 }}</p><p class="mt-2 text-xs text-white/70">Daftar tunggu</p></li>
        @unless ($acara->gratis())
            <li class="tile-metrik"><p class="angka-metrik">{{ $laporan['menunggu'] }}</p><p class="mt-2 text-xs text-white/70">Menunggu bayar</p></li>
            @can('kelola-pembayaran')
                <li class="tile-metrik"><p class="angka-metrik text-2xl">{{ \App\Support\Rupiah::format($laporan['pemasukan']) }}</p><p class="mt-2 text-xs text-white/70">Pemasukan ({{ $laporan['lunas'] }} lunas)</p></li>
                <li class="tile-metrik"><p class="angka-metrik">{{ $laporan['refund'] }}</p><p class="mt-2 text-xs text-white/70">Refund (dikembalikan {{ \App\Support\Rupiah::format($laporan['dikembalikan']) }})</p></li>
            @endcan
        @endunless
    </ul>

    <section class="mt-10">
        <h2 class="text-xl">Peserta & presensi</h2>
        <div class="panel-kaca mt-4 overflow-x-auto">
            <table class="tabel">
                <thead><tr><th>Nama</th><th>Kontak</th><th>Status</th>@unless ($acara->gratis())<th>Pembayaran</th>@endunless<th>Mendaftar</th><th class="text-right">Aksi</th></tr></thead>
                <tbody>
                    @forelse ($peserta as $p)
                        <tr>
                            <td>
                                @if ($p->user && ! $p->user->trashed())
                                    <a href="{{ route('admin.anggota.show', $p->user) }}" class="text-white hover:text-sky-200">{{ $p->user->nama }}</a>
                                @else
                                    <span class="text-white/70">Anggota terhapus</span>
                                @endif
                            </td>
                            <td class="text-xs">{{ $p->user?->trashed() ? '—' : $p->user?->wa }}<br><span class="text-white/70">{{ $p->user?->trashed() ? '' : $p->user?->email }}</span></td>
                            <td><span @class(['status', 'status--hijau' => $p->status === 'terdaftar', 'status--kuning' => in_array($p->status, ['menunggu_bayar', 'daftar_tunggu'], true)])>{{ $p->statusLabel() }}</span></td>
                            @unless ($acara->gratis())
                                <td class="whitespace-nowrap text-xs">{{ $p->pembayaran?->statusLabel() ?? '—' }}<br><span class="text-white/70">{{ $p->pembayaran?->totalLabel() }}</span></td>
                            @endunless
                            <td class="whitespace-nowrap text-xs text-white/70">{{ $p->created_at->translatedFormat('j M H.i') }}</td>
                            <td>
                                <div class="flex flex-wrap items-center justify-end gap-2">
                                    @if ($p->status === 'terdaftar')
                                        <form method="POST" action="{{ route('admin.peserta.hadir', $p) }}">
                                            @csrf @method('PATCH')
                                            <input type="hidden" name="hadir" value="{{ $p->hadir_at ? 0 : 1 }}">
                                            <button type="submit" @class(['tombol-kecil whitespace-nowrap', '!border-emerald-300/40 !bg-emerald-300/10 !text-emerald-200' => $p->hadir_at])>{{ $p->hadir_at ? '✓ Hadir' : 'Tandai hadir' }}</button>
                                        </form>
                                    @endif
                                    @if ($p->aktif() && ! $acara->sudahSelesai())
                                        <form method="POST" action="{{ route('admin.peserta.keluarkan', $p) }}" data-konfirmasi="Keluarkan {{ $p->user?->nama }} dari acara ini? Kursinya dibuka lagi untuk daftar tunggu.{{ $p->pembayaran?->status === 'lunas' ? ' Pembayarannya masuk antrean refund.' : '' }}">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="tombol-kecil whitespace-nowrap !border-red-400/35 !bg-red-400/10 !text-red-200 hover:!bg-red-400/20">Keluarkan</button>
                                        </form>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-8 text-center text-white/70">Belum ada pendaftar.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>

    @if ($acara->sertifikat_aktif)
        <section class="mt-10">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <h2 class="text-xl">Sertifikat</h2>
                @can('kelola-sertifikat')
                    @if ($acara->sudahSelesai())
                        <form method="POST" action="{{ route('admin.sertifikat.terbitkan', $acara) }}" data-konfirmasi="Terbitkan sertifikat untuk semua peserta yang hadir dan pemateri? Penerima dikabari lewat email.">
                            @csrf
                            <button type="submit" class="tombol-utama"><x-ikon nama="award" class="size-4" />{{ $sertifikat->isEmpty() ? 'Terbitkan sertifikat' : 'Terbitkan susulan' }}</button>
                        </form>
                    @else
                        <p class="text-sm text-white/70">Bisa diterbitkan setelah acara selesai.</p>
                    @endif
                @endcan
            </div>
            @if ($sertifikat->isNotEmpty())
                <div class="panel-kaca mt-4 overflow-x-auto">
                    <table class="tabel">
                        <thead><tr><th>Nomor</th><th>Nama</th><th>Peran</th><th>Status</th><th class="text-right">Aksi</th></tr></thead>
                        <tbody>
                            @foreach ($sertifikat as $s)
                                <tr>
                                    <td class="tabular-nums text-xs">{{ $s->nomor }}</td>
                                    <td>{{ $s->nama_tercetak }}</td>
                                    <td>{{ $s->peranLabel() }}</td>
                                    <td><span @class(['status', 'status--hijau' => $s->sah(), 'status--merah' => ! $s->sah()])>{{ $s->sah() ? 'Sah' : 'Dicabut' }}</span></td>
                                    <td class="text-right">
                                        <a href="{{ route('admin.sertifikat.unduh', $s) }}" class="tombol-kecil">PDF</a>
                                        <a href="{{ $s->urlVerifikasi() }}" class="tombol-kecil" target="_blank">Verifikasi</a>
                                        @if ($s->sah() && auth()->user()->can('kelola-sertifikat'))
                                            <form method="POST" action="{{ route('admin.sertifikat.cabut', $s) }}" class="mt-2 flex justify-end gap-2" data-konfirmasi="Cabut sertifikat {{ $s->nomor }}?">
                                                @csrf @method('PATCH')
                                                <label class="sr-only" for="alasan-{{ $s->id }}">Alasan pencabutan</label>
                                                <input id="alasan-{{ $s->id }}" name="alasan" class="input !min-h-9 w-40 !py-1 text-xs" placeholder="Alasan cabut" required minlength="5">
                                                <button type="submit" class="tombol-bahaya !min-h-9">Cabut</button>
                                            </form>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </section>
    @endif
@endsection
