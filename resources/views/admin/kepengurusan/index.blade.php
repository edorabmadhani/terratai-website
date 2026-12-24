@extends('layouts.admin')

@section('title', 'Kepengurusan')

@section('isi')
    <h1 class="text-3xl">Kepengurusan</h1>
    <p class="mt-2 text-sm text-white/70">Undang anggota yang sudah terdaftar menjadi pengurus. Hak panel mengikuti jabatan dan hanya berlaku selama periodenya berjalan. Pengurus yang setuju tampil, nama dan nomor WA-nya muncul di halaman utama.</p>

    @if ($semuaPeriode->isNotEmpty())
        <nav class="mt-6 flex flex-wrap gap-2" aria-label="Periode">
            @foreach ($semuaPeriode as $periodeItem)
                <a href="{{ route('admin.kepengurusan.index', ['periode' => $periodeItem->id]) }}" @class(['tombol-kecil', '!border-merek/50 !bg-merek/10' => $periode?->id === $periodeItem->id])>
                    {{ $periodeItem->nama }}@if ($periodeItem->sedangBerjalan()) <span class="rounded-full bg-merek px-1.5 tabular-nums text-[0.65rem] text-latar">berjalan</span>@endif
                </a>
            @endforeach
        </nav>
    @endif

    @if ($periode)
        <p class="mt-4 text-sm text-white/70">Periode <strong class="text-white">{{ $periode->nama }}</strong>: {{ $periode->mulai->translatedFormat('j M Y') }} – {{ $periode->selesai->translatedFormat('j M Y') }}@if (! $periode->sedangBerjalan()) <span class="status status--kuning">belum/tidak berjalan — hak panel belum aktif</span>@endif</p>

        @php $bukaUndangan = $periode->selesai->endOfDay()->isFuture(); @endphp
        @if ($bukaUndangan)
            <p class="mt-2 text-xs text-white/70">Undang langsung dari kartu jabatannya. Calon harus anggota terdaftar (profil lengkap, 18 tahun ke atas); undangan berlaku {{ \App\Models\JabatanPengurus::MASA_UNDANGAN_HARI }} hari lewat email dan dasbornya.</p>
        @endif

        <div class="mt-6 grid grid-cols-1 items-start gap-4 lg:grid-cols-2">
            @foreach (\App\Models\JabatanPengurus::semuaJabatan() as $kodeJabatan => $namaJabatan)
                @php
                    $isiJabatan = $jabatan->get($kodeJabatan, collect());
                    $terisi = $isiJabatan->whereIn('status', [\App\Models\JabatanPengurus::AKTIF, \App\Models\JabatanPengurus::DIUNDANG]);
                    $adaKoordinator = $terisi->contains('koordinator', true);
                    $inti = \App\Models\JabatanPengurus::inti($kodeJabatan);
                    $bisaUndang = $bukaUndangan && ! ($inti && $adaKoordinator) && auth()->user()->can('atur-jabatan', [$kodeJabatan]);
                @endphp
                <section id="kartu-{{ $kodeJabatan }}" class="panel-kaca scroll-mt-24 p-5" aria-labelledby="jabatan-{{ $kodeJabatan }}">
                    <div class="flex items-start justify-between gap-3">
                        <h2 id="jabatan-{{ $kodeJabatan }}" class="text-lg">{{ $namaJabatan }}</h2>
                        <span class="text-xs text-white/70">{{ collect(\App\Models\JabatanPengurus::HAK[$kodeJabatan])->map(fn ($h) => \App\Models\JabatanPengurus::KETERANGAN_HAK[$h] ?? $h)->take(2)->implode(' · ') }}@if (count(\App\Models\JabatanPengurus::HAK[$kodeJabatan]) > 2) …@endif</span>
                    </div>
                    <ul class="mt-3 space-y-3">
                        @forelse ($isiJabatan as $jabatanItem)
                            <li class="rounded-lg border border-garis p-3 text-sm">
                                <div class="flex flex-wrap items-center gap-2">
                                    <strong class="text-white">{{ $jabatanItem->user->nama }}</strong>
                                    @unless (\App\Models\JabatanPengurus::inti($kodeJabatan))<span class="text-white/70">{{ $jabatanItem->koordinator ? 'Koordinator' : 'Anggota divisi' }}</span>@endunless
                                    <span @class(['status', 'status--hijau' => $jabatanItem->status === 'aktif', 'status--kuning' => $jabatanItem->menunggu(), 'status--merah' => in_array($jabatanItem->status, ['ditolak', 'dibatalkan'], true)])>{{ $jabatanItem->statusLabel() }}</span>
                                    @if ($jabatanItem->status === 'aktif')<span class="text-xs text-white/70">{{ $jabatanItem->setuju_tampil_at ? 'tampil di beranda' : 'tidak tampil di beranda' }}</span>@endif
                                </div>
                                <p class="mt-1 text-xs text-white/70">
                                    Diundang {{ $jabatanItem->pengundang?->nama ?? '—' }}, {{ $jabatanItem->created_at->translatedFormat('j M Y') }}@if ($jabatanItem->menunggu()) · berlaku sampai {{ $jabatanItem->kedaluwarsa_at->translatedFormat('j M H.i') }}@endif
                                    @if ($jabatanItem->alasan_berakhir) · {{ $jabatanItem->alasan_berakhir }}@endif
                                </p>
                                @can('atur-jabatan', [$kodeJabatan, $jabatanItem->user])
                                    @if ($jabatanItem->status === 'diundang')
                                        <form method="POST" action="{{ route('admin.kepengurusan.batal', $jabatanItem) }}" class="mt-2" data-konfirmasi="Batalkan undangan untuk {{ $jabatanItem->user->nama }}?">
                                            @csrf @method('DELETE')
                                            <button type="submit" class="text-xs text-white/70 hover:text-red-300">Batalkan undangan</button>
                                        </form>
                                    @elseif ($jabatanItem->status === 'aktif')
                                        <form method="POST" action="{{ route('admin.kepengurusan.copot', $jabatanItem) }}" class="mt-2 flex flex-wrap items-center gap-2" data-konfirmasi="Copot {{ $jabatanItem->user->nama }} dari {{ $jabatanItem->label() }}? Hak panelnya langsung dicabut.">
                                            @csrf @method('PATCH')
                                            <label class="sr-only" for="alasan-{{ $jabatanItem->id }}">Alasan</label>
                                            <input id="alasan-{{ $jabatanItem->id }}" name="alasan" class="input !w-auto grow !py-1 text-xs" required minlength="5" maxlength="200" placeholder="Alasan dicopot">
                                            <button type="submit" class="text-xs text-white/70 hover:text-red-300">Copot</button>
                                        </form>
                                    @endif
                                @endcan
                            </li>
                        @empty
                            <li class="text-sm text-white/70">Belum terisi.</li>
                        @endforelse
                    </ul>

                    @if ($bisaUndang)
                        <details class="mt-4 border-t border-garis pt-4" @if ($untuk === $kodeJabatan) open @endif>
                            <summary class="tombol-kecil cursor-pointer list-none"><x-ikon nama="user-plus" class="size-4" />Undang {{ $namaJabatan }}</summary>
                            <form method="GET" action="{{ route('admin.kepengurusan.index') }}#kartu-{{ $kodeJabatan }}" class="mt-3 flex flex-wrap gap-2">
                                <input type="hidden" name="periode" value="{{ $periode->id }}">
                                <input type="hidden" name="untuk" value="{{ $kodeJabatan }}">
                                <label class="sr-only" for="cari-{{ $kodeJabatan }}">Nama anggota</label>
                                <input id="cari-{{ $kodeJabatan }}" name="cari" value="{{ $untuk === $kodeJabatan ? $cari : '' }}" class="input !w-auto grow !py-1.5 text-sm" minlength="2" required placeholder="Ketik nama anggota" @if ($untuk === $kodeJabatan && $cari === '') autofocus @endif>
                                <button type="submit" class="tombol-kecil">Cari</button>
                            </form>

                            @if ($untuk === $kodeJabatan && $cari !== '')
                                <ul class="mt-3 space-y-2">
                                    @forelse ($kandidat as $calon)
                                        <li class="flex flex-col gap-2 rounded-lg border border-garis p-3 sm:flex-row sm:items-center sm:justify-between">
                                            <div class="min-w-0">
                                                <p class="text-sm text-white">{{ $calon['user']->nama }}</p>
                                                <p class="text-xs text-white/70">{{ $calon['user']->wilayahPublik() ?: 'Wilayah belum diisi' }}@if ($calon['user']->profesi) · {{ $calon['user']->profesi }}@endif @if ($calon['user']->bersedia_pengurus) · bersedia jadi pengurus: {{ \App\Support\Survei::KESEDIAAN_PENGURUS[$calon['user']->bersedia_pengurus] ?? $calon['user']->bersedia_pengurus }}@endif</p>
                                            </div>
                                            @if ($calon['alasan'])
                                                <span class="text-xs text-white/70">Tidak bisa diundang: {{ $calon['alasan'] }}</span>
                                            @elseif (! auth()->user()->can('atur-jabatan', [$kodeJabatan, $calon['user']]))
                                                <span class="text-xs text-white/70">Tidak bisa mengundang akun ini.</span>
                                            @else
                                                <form method="POST" action="{{ route('admin.kepengurusan.undang', $periode) }}" class="flex shrink-0 flex-wrap items-center gap-2">
                                                    @csrf
                                                    <input type="hidden" name="user_id" value="{{ $calon['user']->id }}">
                                                    <input type="hidden" name="jabatan" value="{{ $kodeJabatan }}">
                                                    @unless ($inti)
                                                        <label class="flex items-center gap-1.5 text-xs text-white/70" @if ($adaKoordinator) title="Divisi ini sudah punya koordinator" @endif>
                                                            <input type="checkbox" name="koordinator" value="1" @checked(! $adaKoordinator) @disabled($adaKoordinator)> Koordinator
                                                        </label>
                                                    @endunless
                                                    <button type="submit" class="tombol-utama !py-1.5 text-sm">Undang</button>
                                                </form>
                                            @endif
                                        </li>
                                    @empty
                                        <li class="text-sm text-white/70">Tidak ada anggota aktif dengan nama itu.</li>
                                    @endforelse
                                </ul>
                            @endif
                        </details>
                    @endif
                </section>
            @endforeach
        </div>

    @endif

    <section class="panel-kaca mt-8 p-6" aria-labelledby="judul-periode">
        <h2 id="judul-periode" class="text-xl">{{ $periode ? 'Tambah periode' : 'Buat periode kepengurusan pertama' }}</h2>
        <form method="POST" action="{{ route('admin.kepengurusan.periode') }}" class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-4">
            @csrf
            <div>
                <label class="label" for="nama-periode">Nama</label>
                <input id="nama-periode" name="nama" value="{{ old('nama') }}" class="input" required maxlength="40" placeholder="2026/2027">
            </div>
            <div>
                <label class="label" for="mulai">Mulai</label>
                <input id="mulai" type="date" name="mulai" value="{{ old('mulai') }}" class="input" required>
            </div>
            <div>
                <label class="label" for="selesai">Selesai</label>
                <input id="selesai" type="date" name="selesai" value="{{ old('selesai') }}" class="input" required>
            </div>
            <div class="flex items-end"><button type="submit" class="tombol-utama w-full">Simpan periode</button></div>
        </form>
    </section>
@endsection
