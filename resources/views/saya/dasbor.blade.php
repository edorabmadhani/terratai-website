@extends('layouts.saya')

@section('title', 'Dasbor | '.$situs->nama_pendek)

@section('isi-saya')
    <header class="mb-10 flex flex-col gap-5 sm:flex-row sm:items-center">
        @include('partials.avatar', ['orang' => $user, 'ukuran' => 'size-16 text-2xl', 'px' => 64])
        <div>
            <h1 class="text-3xl sm:text-4xl">Halo, {{ \Illuminate\Support\Str::before($user->nama, ' ') }}</h1>
            <p class="mt-1 text-sm text-white/70">{{ $user->peranLabel() }} sejak {{ $user->profil_lengkap_at->translatedFormat('j F Y') }}@if ($user->urlProfil()) · <a href="{{ $user->urlProfil() }}" class="tautan">lihat profil publik</a>@endif</p>
        </div>
    </header>

    @if (! $user->profilPublik() && ! $user->diBawah18())
        <section class="pesan pesan--info mb-6 items-center justify-between max-sm:flex-col max-sm:items-start" aria-label="Profil direktori">
            <p><strong>Profilmu belum tampil di direktori anggota.</strong> Tampilkan agar sesama anggota bisa menemukan teman belajar dengan minat yang sama. Yang tampil hanya nama, foto, kabupaten/kota, profesi, bio, dan minat — nomor WA, email, dan usia tidak pernah.</p>
            <form method="POST" action="{{ route('saya.direktori') }}" class="shrink-0">
                @csrf @method('PATCH')
                <button type="submit" class="tombol-utama">Tampilkan profil saya</button>
            </form>
        </section>
    @endif

    @foreach ($undanganPengurus as $undangan)
        <a href="{{ route('saya.kepengurusan.show', $undangan) }}" class="pesan pesan--info mb-4 flex items-center justify-between gap-4 hover:border-merek/40">
            <span><strong>Undangan pengurus: {{ $undangan->label() }}</strong><span class="block text-sm text-white/70">Periode {{ $undangan->periode->nama }}. Berlaku sampai {{ $undangan->kedaluwarsa_at->translatedFormat('j M Y H.i') }} WIB.</span></span>
            <span class="tombol-kecil shrink-0">Lihat</span>
        </a>
    @endforeach
    @if ($jabatanSaya)
        <a href="{{ route('saya.kepengurusan.show', $jabatanSaya) }}" class="pesan mb-4 flex items-center justify-between gap-4 hover:border-merek/40">
            <span><strong>{{ $jabatanSaya->label() }}</strong><span class="block text-sm text-white/70">{{ $jabatanSaya->setuju_tampil_at ? 'Tampil di halaman utama.' : 'Tidak tampil di halaman utama.' }} Atur atau mundur di sini.</span></span>
            <span class="tombol-kecil shrink-0">Atur</span>
        </a>
    @endif

    @foreach ($lombaSaya as $barisLomba)
        @php
            $lombaItem = $barisLomba['lomba'];
            $tenggatLomba = $lombaItem->tenggat_at->copy()->timezone('Asia/Jakarta');
        @endphp
        @if ($barisLomba['juri'])
            <a href="{{ route('lomba.juri.index', $lombaItem) }}" class="pesan pesan--info mb-4 flex items-center justify-between gap-4 hover:border-merek/40">
                <span><strong>Kamu juri {{ $lombaItem->judul }}</strong><span class="block text-sm text-white/70">{{ $lombaItem->juriDibuka() ? 'Penilaian sudah dibuka. Karya tampil anonim.' : 'Penilaian dibuka setelah pengumpulan ditutup '.$tenggatLomba->translatedFormat('j M Y H.i').' WIB.' }}</span></span>
                <span class="tombol-kecil shrink-0"><x-ikon nama="trophy" class="size-4" />Halaman juri</span>
            </a>
        @else
            <a href="{{ route('lomba.kiriman', $lombaItem) }}" class="pesan pesan--info mb-4 flex items-center justify-between gap-4 hover:border-merek/40">
                <span><strong>{{ $lombaItem->judul }}</strong><span class="block text-sm text-white/70">
                    @if (! $barisLomba['kiriman'])
                        Kamu belum mengirim karya.
                    @elseif ($barisLomba['kiriman']->lengkap_at)
                        Karyamu sudah lengkap, masih bisa diganti.
                    @else
                        Karyamu belum lengkap.
                    @endif
                    Ditutup {{ $tenggatLomba->translatedFormat('j M Y H.i') }} WIB.
                </span></span>
                <span class="tombol-kecil shrink-0"><x-ikon nama="trophy" class="size-4" />{{ $barisLomba['kiriman'] ? 'Lihat kiriman' : 'Unggah karya' }}</span>
            </a>
        @endif
    @endforeach

    @foreach ($votingBaru as $v)
        <a href="{{ $v->url() }}" class="pesan pesan--info mb-4 flex items-center justify-between gap-4 hover:border-merek/40">
            <span><strong>Voting: {{ $v->judul }}</strong><span class="block text-sm text-white/70">Ditutup {{ $v->selesai_at->translatedFormat('j M Y H.i') }} WIB. Suaramu belum masuk.</span></span>
            <span class="tombol-kecil shrink-0">Pilih</span>
        </a>
    @endforeach

    @if ($situs->waGrup())
        <section class="panel-kaca mb-8 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between" aria-labelledby="judul-grup-wa">
            <div class="flex items-start gap-4">
                <span class="grid size-11 shrink-0 place-items-center rounded-xl bg-emerald-400/15 text-emerald-300"><x-ikon nama="whatsapp" class="size-5" /></span>
                <div>
                    <h2 id="judul-grup-wa" class="text-lg">Grup WhatsApp komunitas</h2>
                    <p class="text-sm text-white/70">Info meetup, diskusi, dan tanya jawab sesama anggota. Khusus anggota, mohon jangan sebarkan tautannya.</p>
                </div>
            </div>
            <a href="{{ $situs->waGrup() }}" class="tombol-utama shrink-0" rel="noopener noreferrer" target="_blank">Gabung grup</a>
        </section>
    @endif

    @if ($tagihan->isNotEmpty())
        <section class="mb-8 space-y-3" aria-label="Tagihan">
            @foreach ($tagihan as $t)
                <div class="pesan pesan--info items-center justify-between max-sm:flex-col max-sm:items-start">
                    <p><strong>Menunggu pembayaran:</strong> {{ $t->pendaftaran->acara->judul }} — {{ $t->totalLabel() }}, batas {{ $t->batas_bayar_at->translatedFormat('j M H.i') }} WIB{{ $t->bukti_berkas ? ' (bukti sedang dicek admin)' : '' }}</p>
                    <a href="{{ route('saya.tagihan', $t) }}" class="tombol-kecil shrink-0">Lihat tagihan</a>
                </div>
            @endforeach
        </section>
    @endif

    <section aria-labelledby="judul-acara-saya">
        <div class="flex items-center justify-between">
            <h2 id="judul-acara-saya" class="text-2xl">Acara yang kamu ikuti</h2>
            <a href="{{ route('acara.index') }}" class="inline-flex min-h-11 items-center text-sm text-merek hover:text-white">Cari acara</a>
        </div>
        @forelse ($mendatang as $p)
            @php
                $acaraP = $p->acara;
                $bolehTautan = $p->status === \App\Models\PendaftaranAcara::TERDAFTAR && $acaraP->format !== 'offline' && $acaraP->tautan_online;
            @endphp
            <article class="panel-kaca mt-4 flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span @class(['status', 'status--hijau' => $p->status === 'terdaftar', 'status--kuning' => $p->status !== 'terdaftar'])>{{ $p->statusLabel() }}</span>
                        <span class="tabular-nums text-xs text-white/70">{{ $acaraP->waktuLabel() }}</span>
                    </div>
                    <a href="{{ $acaraP->url() }}" class="mt-2 block text-lg text-white hover:text-sky-200">{{ $acaraP->judul }}</a>
                    <p class="mt-1 text-sm text-white/70">{{ $acaraP->formatLabel() }}@if ($acaraP->lokasi && $acaraP->format !== 'online') · {{ $acaraP->lokasi }}@endif</p>
                </div>
                <div class="flex shrink-0 flex-wrap gap-2">
                    @if ($bolehTautan)
                        <a href="{{ $acaraP->tautan_online }}" class="tombol-utama" rel="noopener" target="_blank"><x-ikon nama="monitor-play" class="size-4" />Gabung online</a>
                    @endif
                    @if ($p->status === 'menunggu_bayar' && $p->pembayaran)
                        <a href="{{ route('saya.tagihan', $p->pembayaran) }}" class="tombol-utama">Bayar</a>
                    @endif
                    <a href="{{ $acaraP->url() }}" class="tombol-kecil">Detail</a>
                </div>
            </article>
        @empty
            <div class="panel-kaca mt-4 p-6 text-sm text-white/70">Belum ada acara mendatang. <a href="{{ route('acara.index') }}" class="tautan">Lihat jadwal acara</a>.</div>
        @endforelse
    </section>

    <section id="sertifikat" class="mt-12" aria-labelledby="judul-sertifikat">
        <h2 id="judul-sertifikat" class="text-2xl">Sertifikat</h2>
        @forelse ($sertifikat as $s)
            <div class="panel-kaca mt-4 flex flex-col gap-3 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div class="flex items-start gap-3">
                    <x-ikon nama="award" class="mt-1 size-5 text-merek" />
                    <div>
                        <p class="text-white">{{ $s->acara->judul }}</p>
                        <p class="tabular-nums text-xs text-white/70">{{ $s->peranLabel() }} · {{ $s->nomor }}</p>
                    </div>
                </div>
                <div class="flex gap-2">
                    <a href="{{ route('saya.sertifikat.unduh', $s) }}" class="tombol-utama"><x-ikon nama="file-text" class="size-4" />Unduh PDF</a>
                    <a href="{{ $s->urlVerifikasi() }}" class="tombol-kecil">Tautan verifikasi</a>
                </div>
            </div>
        @empty
            <p class="mt-4 text-sm text-white/70">Sertifikat muncul di sini setelah kamu hadir di acara bersertifikat dan pengurus menerbitkannya.</p>
        @endforelse
    </section>

    @if ($riwayat->isNotEmpty())
        <section class="mt-12" aria-labelledby="judul-riwayat">
            <h2 id="judul-riwayat" class="text-2xl">Riwayat</h2>
            <ul class="mt-4 divide-y divide-white/[0.06] rounded-2xl border border-white/[0.06]">
                @foreach ($riwayat as $p)
                    <li class="flex flex-col gap-1 px-5 py-3 text-sm sm:flex-row sm:items-center sm:gap-4">
                        <span class="w-28 shrink-0 tabular-nums text-xs text-white/70">{{ $p->acara->mulai_at->translatedFormat('j M Y') }}</span>
                        <a href="{{ $p->acara->url() }}" class="flex min-h-11 flex-1 items-center text-white/80 hover:text-white">{{ $p->acara->judul }}</a>
                        <span class="status">{{ $p->hadir_at ? 'Hadir' : ($p->acara->batal() ? 'Acara batal' : $p->statusLabel()) }}</span>
                        @if ($p->pembayaran && in_array($p->pembayaran->status, ['lunas', 'minta_refund', 'dikembalikan'], true))
                            <a href="{{ route('saya.tagihan.kuitansi', $p->pembayaran) }}" class="text-xs text-merek hover:text-white">Kuitansi</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>
    @endif

    <div class="mt-12 grid grid-cols-1 gap-6 md:grid-cols-2">
        <section class="panel-kaca p-6" aria-labelledby="judul-karya-saya">
            <div class="flex items-center justify-between">
                <h2 id="judul-karya-saya" class="text-xl">Karya</h2>
                <a href="{{ route('saya.karya.create') }}" class="inline-flex min-h-11 items-center text-sm text-merek hover:text-white">+ Tambah</a>
            </div>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($karya as $k)
                    <li class="flex items-center justify-between gap-3"><span class="truncate text-white/80">{{ $k->judul }}</span><span @class(['status', 'status--hijau' => $k->status === 'tayang', 'status--kuning' => $k->status === 'menunggu', 'status--merah' => $k->status === 'ditolak'])>{{ $k->statusLabel() }}</span></li>
                @empty
                    <li class="text-white/70">Pamerkan hasil ngoprekmu di etalase komunitas.</li>
                @endforelse
            </ul>
        </section>
        <section class="panel-kaca p-6" aria-labelledby="judul-tulisan-saya">
            <div class="flex items-center justify-between">
                <h2 id="judul-tulisan-saya" class="text-xl">Tulisan</h2>
                <a href="{{ route('saya.tulisan.create') }}" class="inline-flex min-h-11 items-center text-sm text-merek hover:text-white">+ Tulis</a>
            </div>
            <ul class="mt-4 space-y-2 text-sm">
                @forelse ($tulisan as $t)
                    <li class="flex items-center justify-between gap-3"><span class="truncate text-white/80">{{ $t->judul }}</span><span @class(['status', 'status--hijau' => $t->status === 'terbit', 'status--kuning' => $t->status === 'menunggu', 'status--merah' => $t->status === 'ditolak'])>{{ $t->statusLabel() }}</span></li>
                @empty
                    <li class="text-white/70">Bagikan tips, tutorial, atau rekap meetup di blog komunitas.</li>
                @endforelse
            </ul>
        </section>
    </div>

    <section class="mt-12" aria-labelledby="judul-sebaran-anggota">
        <h2 id="judul-sebaran-anggota" class="text-2xl">Sebaran anggota</h2>
        <p class="mt-1 text-sm text-white/70">Rincian sampai kecamatan, hanya untuk anggota. Bantu pengurus memilih lokasi meetup yang paling dekat.</p>
        <div class="panel-kaca mt-5 p-6" data-sebaran data-url="{{ route('saya.sebaran') }}" data-versi="{{ $sebaran['versi'] }}">
            @include('partials.sebaran.isi', ['sebaran' => $sebaran, 'detail' => true, 'idSvg' => 'sebaran-anggota'])
        </div>
    </section>
@endsection
