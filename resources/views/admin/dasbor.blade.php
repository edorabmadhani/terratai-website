@extends('layouts.admin')

@section('title', 'Ringkasan')

@section('isi')
    <h1 class="text-3xl">Ringkasan</h1>
    @php
        $kartu = [
            ['Anggota aktif', $angka['anggota'], '+'.$angka['anggota_baru'].' 7 hari · '.$keanggotaan['total'].' akun', 'users-round', route('admin.anggota.index'), 'lihat-data-pribadi'],
            ['Acara mendatang', $angka['acara_mendatang'], 'terbit', 'calendar-days', route('admin.acara.index'), 'kelola-acara'],
            ['Perlu verifikasi bayar', $angka['verifikasi'], $angka['refund'].' antrean refund', 'wallet', route('admin.pembayaran.index'), 'kelola-pembayaran'],
            ['Karya menunggu', $angka['karya'], 'moderasi', 'rocket', route('admin.karya.index'), 'kelola-konten'],
            ['Tulisan menunggu', $angka['tulisan'], 'moderasi', 'newspaper', route('admin.blog.index', ['status' => 'menunggu']), 'kelola-konten'],
            ['Kemitraan baru', $angka['kemitraan'], 'pengajuan', 'handshake', route('admin.kemitraan.index'), 'kelola-kemitraan'],
        ];
    @endphp
    <ul class="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2 xl:grid-cols-6">
        @foreach ($kartu as [$labelK, $nilaiK, $ketK, $ikonK, $urlK, $hakK])
            @can($hakK)
                <li>
                    <a href="{{ $urlK }}" class="tile-metrik panel-kaca-hover block">
                        <x-ikon :nama="$ikonK" class="size-4 text-merek" />
                        <p class="angka-metrik mt-4">{{ $nilaiK }}</p>
                        <p class="mt-2 text-sm text-white/70">{{ $labelK }}</p>
                        <p class="tabular-nums text-xs text-white/70">{{ $ketK }}</p>
                    </a>
                </li>
            @endcan
        @endforeach
    </ul>

    @can('lihat-data-pribadi')
        @php
            $hariGabung = collect(range(13, 0))->mapWithKeys(fn ($m) => [now()->subDays($m)->format('Y-m-d') => (int) ($keanggotaan['harian'][now()->subDays($m)->format('Y-m-d')] ?? 0)]);
            $maksGabung = max(1, $hariGabung->max());
        @endphp
        <section class="panel-kaca mt-10 p-6">
            <h2 class="text-xl">Keanggotaan</h2>
            <div class="mt-5 grid grid-cols-1 gap-8 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.4fr)]">
                <ul class="divide-y divide-white/[0.06] text-sm">
                    @foreach ([
                        ['Aktif (profil lengkap)', $keanggotaan['aktif'], route('admin.anggota.index')],
                        ['Sudah login, survei belum diisi', $keanggotaan['belum_lengkap'], route('admin.anggota.index', ['status' => 'belum-lengkap'])],
                        ['Impor Google Form, belum konfirmasi', $keanggotaan['impor'], route('admin.anggota.index', ['status' => 'impor'])],
                        ['Diblokir', $keanggotaan['diblokir'], route('admin.anggota.index', ['status' => 'diblokir'])],
                    ] as [$labelA, $nilaiA, $urlA])
                        <li><a href="{{ $urlA }}" class="flex items-center justify-between gap-3 py-2.5 hover:text-white"><span class="text-white/70">{{ $labelA }}</span><span class="tabular-nums text-white">{{ $nilaiA }}</span></a></li>
                    @endforeach
                    <li class="flex items-center justify-between gap-3 py-2.5"><span class="text-white">Total akun</span><span class="tabular-nums text-white">{{ $keanggotaan['total'] }}</span></li>
                </ul>
                <div>
                    <p class="text-sm text-white/70">Bergabung per hari (login pertama), 14 hari terakhir</p>
                    <ul class="mt-3 space-y-1.5">
                        @foreach ($hariGabung as $tglG => $nG)
                            <li class="grid grid-cols-[4.5rem_1fr_2rem] items-center gap-3 text-xs">
                                <span class="tabular-nums text-white/70">{{ \Illuminate\Support\Carbon::parse($tglG)->translatedFormat('D j/n') }}</span>
                                <meter class="h-2 w-full" min="0" max="{{ $maksGabung }}" value="{{ $nG }}" aria-label="Bergabung {{ $tglG }}"></meter>
                                <span class="text-right tabular-nums text-white/70">{{ $nG }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            </div>
        </section>
    @endcan

    <div class="mt-10 grid grid-cols-1 gap-6 xl:grid-cols-2">
        <section class="panel-kaca p-6">
            <div class="flex items-center justify-between">
                <h2 class="text-xl">Acara mendatang</h2>
                @can('kelola-acara')<a href="{{ route('admin.acara.create') }}" class="tombol-kecil">+ Acara baru</a>@endcan
            </div>
            <ul class="mt-4 divide-y divide-white/[0.06]">
                @forelse ($mendatang as $a)
                    <li class="flex items-center justify-between gap-3 py-3 text-sm">
                        <div class="min-w-0">
                            <p class="truncate text-white">{{ $a->judul }}</p>
                            <p class="tabular-nums text-xs text-white/70">{{ $a->mulai_at->translatedFormat('D, j M H.i') }} · {{ $a->kursi_terpakai }}{{ $a->kuota ? '/'.$a->kuota : '' }} peserta</p>
                        </div>
                        @can('kelola-acara')<a href="{{ route('admin.peserta.index', $a) }}" class="tombol-kecil shrink-0">Peserta</a>@endcan
                    </li>
                @empty
                    <li class="py-3 text-sm text-white/70">Belum ada acara terjadwal.</li>
                @endforelse
            </ul>
        </section>
        <section class="panel-kaca p-6">
            <h2 class="text-xl">Sertifikat belum diterbitkan</h2>
            <ul class="mt-4 divide-y divide-white/[0.06]">
                @forelse ($perluSertifikat as $a)
                    <li class="flex items-center justify-between gap-3 py-3 text-sm">
                        <span class="truncate text-white">{{ $a->judul }}</span>
                        <a href="{{ route('admin.peserta.index', $a) }}" class="tombol-kecil shrink-0">Terbitkan</a>
                    </li>
                @empty
                    <li class="py-3 text-sm text-white/70">Semua acara bersertifikat sudah diterbitkan.</li>
                @endforelse
            </ul>
        </section>
    </div>
@endsection
