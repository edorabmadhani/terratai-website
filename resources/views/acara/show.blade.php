@extends('layouts.app')

@section('title', \Illuminate\Support\Str::limit($acara->judul, 44, '').' | '.$situs->nama_pendek)
@section('deskripsi', $acara->ringkasan)
@if ($ogFoto = \App\Services\PemrosesFoto::og($acara->foto))
    @section('og_gambar', $ogFoto)
@endif

@push('jsonld')
    <script type="application/ld+json">{!! \App\Support\Seo::json(\App\Support\Seo::acara($acara, $situs)) !!}</script>
@endpush

@section('isi')
    @php
        $sisa = $acara->sisaKursi();
        $statusDaftar = $pendaftaran?->aktif() ? $pendaftaran->status : null;
    @endphp
    <article class="relative isolate overflow-hidden pb-24 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto grid max-w-6xl grid-cols-1 gap-10 px-4 sm:px-6 lg:grid-cols-12">
            <div class="lg:col-span-7">
                <a href="{{ route('acara.index') }}" class="inline-flex items-center gap-1.5 text-sm text-white/70 hover:text-white">
                    <x-ikon nama="chevron-right" class="size-4 rotate-180" />Semua acara
                </a>
                <div class="mt-6 flex flex-wrap items-center gap-2">
                    @if ($acara->batal())
                        <span class="status status--merah">Dibatalkan</span>
                    @elseif ($acara->sudahSelesai())
                        <span class="status">Sudah terlaksana</span>
                    @endif
                    @if ($acara->program?->tampil())
                        <a href="{{ $acara->program->url() }}" class="status hover:text-white">{{ $acara->program->nama }}</a>
                    @endif
                    @if ($acara->kategori)
                        <span class="status status--biru">{{ \App\Support\Minat::label($acara->kategori) }}</span>
                    @endif
                    @if ($acara->level)
                        <span class="status">{{ \App\Support\Minat::LEVEL[$acara->level] ?? $acara->level }}</span>
                    @endif
                </div>
                <h1 class="judul-bagian mt-5">{{ $acara->judul }}</h1>
                <p class="mt-5 text-lg leading-relaxed text-white/70">{{ $acara->ringkasan }}</p>

                @if ($acara->foto)
                    {{-- Poster tampil utuh (tidak dipotong): tegak dibatasi tingginya, klik untuk ukuran penuh --}}
                    @php
                        [$lebarFoto, $tinggiFoto] = \App\Services\PemrosesFoto::ukuran($acara->foto) ?? [1200, 675];
                    @endphp
                    <div class="mt-8">
                        <div data-galeri>
                            <a href="{{ $acara->foto }}" data-foto="Poster {{ $acara->judul }}" class="group relative block overflow-hidden rounded-2xl border border-white/10 bg-black/30">
                                <img src="{{ $acara->foto }}" alt="Poster {{ $acara->judul }}" width="{{ $lebarFoto }}" height="{{ $tinggiFoto }}" fetchpriority="high" class="mx-auto max-h-[75vh] w-auto max-w-full object-contain">
                                <span class="absolute bottom-3 right-3 grid size-9 place-items-center rounded-full bg-black/60 text-white opacity-80 transition group-hover:opacity-100" aria-hidden="true"><x-ikon nama="maximize-2" class="size-4" /></span>
                            </a>
                        </div>
                        @include('partials.lightbox', ['labelLightbox' => 'Poster acara'])
                    </div>
                @endif

                @if ($acara->pemateri->isNotEmpty())
                    <section class="mt-12" aria-labelledby="judul-pemateri">
                        <h2 id="judul-pemateri" class="label-mono">Pemateri</h2>
                        <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2">
                            @foreach ($acara->pemateri as $p)
                                @php
                                    $urlPemateri = $p->user?->urlProfil();
                                @endphp
                                <li class="panel-kaca flex items-center gap-4 p-4">
                                    @if ($p->user)
                                        @include('partials.avatar', ['orang' => $p->user, 'ukuran' => 'size-11 text-lg', 'px' => 44, 'publik' => true])
                                    @else
                                        <span class="avatar size-11 text-lg">{{ mb_substr($p->nama, 0, 1) }}</span>
                                    @endif
                                    <span class="min-w-0">
                                        @if ($urlPemateri)
                                            <a href="{{ $urlPemateri }}" class="block text-white hover:text-sky-200">{{ $p->nama }}</a>
                                        @else
                                            <span class="block text-white">{{ $p->nama }}</span>
                                        @endif
                                        @if ($p->topik)<span class="block text-sm text-white/70">{{ $p->topik }}</span>@endif
                                    </span>
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endif

                @if ($acara->jumlahPesertaPublik() > 0 && ! $acara->batal())
                    <section class="mt-12" aria-labelledby="judul-peserta">
                        <h2 id="judul-peserta" class="label-mono">
                            {{ $acara->pakaiHitunganHadir() ? 'Yang hadir' : ($acara->sudahSelesai() ? 'Peserta' : 'Yang sudah join') }} · {{ $acara->jumlahPesertaPublik() }} orang
                        </h2>
                        <ul class="mt-5 grid grid-cols-4 gap-x-2 gap-y-4 sm:grid-cols-6">
                            @foreach ($wajahPeserta as $orang)
                                <li>
                                    <a href="{{ route('anggota.show', $orang->username) }}" class="group flex flex-col items-center gap-1.5 text-center" title="{{ $orang->nama }}">
                                        @include('partials.avatar', ['orang' => $orang, 'ukuran' => 'size-12 text-lg ring-2 ring-white/10 transition group-hover:ring-merek', 'px' => 48, 'publik' => true])
                                        <span class="w-full truncate text-xs text-white/70 group-hover:text-white">{{ \Illuminate\Support\Str::before($orang->nama, ' ') }}</span>
                                    </a>
                                </li>
                            @endforeach
                            @if ($pesertaLain > 0)
                                <li class="flex flex-col items-center gap-1.5 text-center">
                                    <span class="avatar size-12 bg-none bg-white/[0.08] text-sm text-white/75 ring-2 ring-white/10">+{{ $pesertaLain }}</span>
                                    <span class="text-xs text-white/70">lainnya</span>
                                </li>
                            @endif
                        </ul>
                        @if ($statusDaftar === 'terdaftar' && ! auth()->user()->profilPublik())
                            <p class="mt-4 text-xs text-white/70">Kamu sudah terdaftar. Fotomu tidak muncul di sini karena profilmu tidak tampil di <a href="{{ route('saya.profil') }}" class="tautan">direktori anggota</a>.</p>
                        @endif
                    </section>
                @endif

                @if ($dokumentasi->isNotEmpty())
                    <section class="mt-12" aria-labelledby="judul-dokumentasi">
                        <h2 id="judul-dokumentasi" class="label-mono">Foto kegiatan · {{ $dokumentasi->count() }} foto</h2>
                        <ul class="mt-4 grid grid-cols-2 gap-2 sm:grid-cols-3" data-galeri>
                            @foreach ($dokumentasi as $f)
                                <li>
                                    <a href="{{ $f->path }}" class="block overflow-hidden rounded-xl border border-white/10">
                                        <img src="{{ $f->mini }}" alt="Foto kegiatan {{ $acara->judul }} ({{ $loop->iteration }})" width="{{ $f->lebar }}" height="{{ $f->tinggi }}" loading="lazy" decoding="async" class="aspect-square w-full object-cover transition duration-300 hover:scale-105">
                                    </a>
                                </li>
                            @endforeach
                        </ul>
                        @include('partials.lightbox')
                    </section>
                @endif

                @if ($acara->deskripsi)
                    <div class="isi-teks mt-12">{!! \App\Support\TeksRingan::html($acara->deskripsi) !!}</div>
                @endif

                @if ($rekap->isNotEmpty())
                    <section class="mt-12" aria-labelledby="judul-rekap">
                        <h2 id="judul-rekap" class="label-mono">Rekap acara</h2>
                        <ul class="mt-4 space-y-3">
                            @foreach ($rekap as $r)
                                <li><a href="{{ $r->url() }}" class="panel-kaca panel-kaca-hover block p-5"><span class="text-white">{{ $r->judul }}</span><span class="mt-1 block text-sm text-white/70">{{ $r->ringkasan }}</span></a></li>
                            @endforeach
                        </ul>
                    </section>
                @endif
            </div>

            <aside class="lg:col-span-5">
                <div class="panel-kaca p-6 sm:p-7 lg:sticky lg:top-24">
                    @include('partials.flash')
                    @if ($lomba)
                        <a href="{{ route('lomba.show', $lomba) }}" class="tombol-utama mb-6 w-full"><x-ikon nama="trophy" class="size-4" />{{ $lomba->diumumkan() ? 'Lihat pemenang lomba' : 'Unggah karya lomba' }}</a>
                    @endif
                    <p class="font-judul text-4xl font-semibold text-white">{{ $acara->hargaLabel() }}</p>
                    <dl class="mt-6 space-y-4 text-sm">
                        <div class="flex gap-3"><dt class="sr-only">Waktu</dt><x-ikon nama="calendar-days" class="size-4 text-merek" /><dd class="text-white/75">{{ $acara->waktuLabel() }}</dd></div>
                        <div class="flex gap-3">
                            <dt class="sr-only">Tempat</dt>
                            <x-ikon nama="{{ $acara->format === 'online' ? 'monitor-play' : 'map-pin' }}" class="size-4 text-merek" />
                            <dd class="text-white/75">
                                {{ $acara->formatLabel() }}@if ($acara->lokasi && $acara->format !== 'online') · {{ $acara->lokasi }}@endif
                                @if ($acara->peta_url && $acara->format !== 'online')
                                    <a href="{{ $acara->peta_url }}" class="mt-1 block text-merek hover:text-white" rel="noopener" target="_blank">Buka peta</a>
                                @endif
                                @if ($acara->format !== 'offline' && $statusDaftar !== 'terdaftar')
                                    <span class="mt-1 block text-white/70">Tautan online tampil untuk peserta terdaftar{{ $acara->gratis() ? '' : ' yang sudah lunas' }}.</span>
                                @endif
                            </dd>
                        </div>
                        @if (($acara->jumlah_peserta ?? 0) > 0 && ! $acara->sudahSelesai() && ! $acara->batal())
                            <div class="flex gap-3"><dt class="sr-only">Peserta</dt><x-ikon nama="users-round" class="size-4 text-merek" /><dd class="text-white/75"><a href="#judul-peserta" class="hover:text-white">{{ $acara->jumlah_peserta }} orang sudah join</a></dd></div>
                        @endif
                        @if ($sisa !== null && ! $acara->sudahSelesai() && ! $acara->batal())
                            <div class="flex gap-3"><dt class="sr-only">Kuota</dt><x-ikon nama="ticket" class="size-4 text-merek" /><dd class="text-white/75">{{ $sisa > 0 ? "Sisa {$sisa} dari {$acara->kuota} kursi" : 'Kuota penuh, tersedia daftar tunggu' }}</dd></div>
                        @endif
                        @if ($acara->sertifikat_aktif)
                            <div class="flex gap-3"><dt class="sr-only">Sertifikat</dt><x-ikon nama="award" class="size-4 text-merek" /><dd class="text-white/75">Sertifikat untuk peserta yang hadir</dd></div>
                        @endif
                        @unless ($acara->gratis())
                            <div class="flex gap-3"><dt class="sr-only">Refund</dt><x-ikon nama="rotate-ccw" class="size-4 text-merek" /><dd class="text-white/75">Refund penuh jika batal sebelum {{ $acara->batasRefund()->translatedFormat('j F Y H.i') }} WIB</dd></div>
                        @endunless
                    </dl>

                    <div class="mt-8">
                        @if ($acara->batal())
                            <p class="rounded-xl border border-white/10 bg-white/[0.03] p-4 text-center text-sm text-white/70">Acara ini dibatalkan.</p>
                        @elseif (! $acara->bukaPendaftaran())
                            <p class="rounded-xl border border-white/10 bg-white/[0.03] p-4 text-center text-sm text-white/70">{{ $pendaftaran?->hadir_at ? 'Kamu tercatat hadir di acara ini.' : 'Pendaftaran sudah ditutup.' }}</p>
                        @elseif (! auth()->check())
                            <a href="{{ route('masuk') }}" class="tombol-beam w-full"><span>Masuk untuk mendaftar <x-ikon nama="arrow-right" class="size-4" /></span></a>
                            <p class="mt-3 text-center text-xs text-white/70">Belum anggota? Gabung gratis dengan akun Google.</p>
                        @elseif (! auth()->user()->profilLengkap())
                            <a href="{{ route('saya.profil.awal') }}" class="tombol-beam w-full"><span>Lengkapi profil dulu</span></a>
                        @elseif ($statusDaftar)
                            <div class="rounded-xl border border-emerald-300/25 bg-emerald-300/[0.06] p-4 text-sm">
                                <p class="text-emerald-100"><strong>{{ $pendaftaran->statusLabel() }}</strong>
                                    @if ($statusDaftar === 'daftar_tunggu' && $urutanTunggu) — urutan ke-{{ $urutanTunggu }}@endif
                                </p>
                                @if ($statusDaftar === 'menunggu_bayar' && $pendaftaran->pembayaran)
                                    <p class="mt-1 text-white/70">Bayar {{ $pendaftaran->pembayaran->totalLabel() }} sebelum {{ $pendaftaran->pembayaran->batas_bayar_at->translatedFormat('j M H.i') }} WIB.</p>
                                @endif
                            </div>
                            @if ($statusDaftar === 'terdaftar' && $acara->format !== 'offline' && $acara->tautan_online)
                                <a href="{{ $acara->tautan_online }}" class="tombol-utama mt-4 w-full" rel="noopener" target="_blank"><x-ikon nama="monitor-play" class="size-4" />Buka tautan online</a>
                            @endif
                            @if ($statusDaftar === 'menunggu_bayar' && $pendaftaran->pembayaran)
                                <a href="{{ route('saya.tagihan', $pendaftaran->pembayaran) }}" class="tombol-utama mt-4 w-full">Bayar sekarang</a>
                            @endif
                            @php
                                $bisaRefund = $pendaftaran->pembayaran?->status === 'lunas' && now()->lt($acara->batasRefund());
                            @endphp
                            <form method="POST" action="{{ route('saya.acara.batal', $acara->slug) }}" class="mt-3" data-konfirmasi="{{ $pendaftaran->pembayaran?->status === 'lunas' ? ($bisaRefund ? 'Batalkan pendaftaran? Pembayaranmu akan dikembalikan.' : 'Batas refund sudah lewat. Batalkan tanpa refund?') : 'Batalkan pendaftaran?' }}">
                                @csrf @method('DELETE')
                                <button type="submit" class="w-full text-center text-sm text-white/70 hover:text-red-300">Batalkan pendaftaran</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('saya.acara.daftar', $acara->slug) }}">
                                @csrf
                                <button type="submit" class="tombol-beam w-full"><span>
                                    @if ($sisa === 0)
                                        Masuk daftar tunggu
                                    @elseif ($acara->gratis())
                                        Daftar gratis
                                    @else
                                        Daftar & bayar {{ $acara->hargaLabel() }}
                                    @endif
                                    <x-ikon nama="arrow-right" class="size-4" /></span></button>
                            </form>
                            @unless ($acara->gratis())
                                <p class="mt-3 text-center text-xs text-white/70">Kursi ditahan {{ $acara->batas_bayar_jam }} jam setelah mendaftar sambil menunggu pembayaran.</p>
                            @endunless
                        @endif
                    </div>

                    @unless ($acara->batal())
                        @include('partials.bagikan', [
                            'judulBagikan' => $acara->sudahSelesai() ? 'Bagikan acara' : 'Ajak teman ikut',
                            'url' => route('acara.show', $acara->slug),
                            'judul' => $acara->judul,
                            'teks' => $acara->judul."\n".$acara->waktuLabel().' · '.$acara->formatLabel()
                                .($acara->lokasi && $acara->format !== 'online' ? ' · '.$acara->lokasi : '').' · '.$acara->hargaLabel()
                                ."\n\n".($acara->bukaPendaftaran() ? 'Daftar di sini:' : 'Info lengkap:'),
                        ])
                    @endunless
                </div>
            </aside>
        </div>
        @unless ($acara->batal())
            <div class="mx-auto max-w-3xl px-4 sm:px-6">
                @include('partials.komentar', ['objek' => $acara, 'komentarDaftar' => $komentarDaftar])
            </div>
        @endunless
    </article>
@endsection
