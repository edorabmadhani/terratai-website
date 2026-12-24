@extends('layouts.app')

@section('title', \Illuminate\Support\Str::limit($lomba->judul, 44, '').' | '.$situs->nama_pendek)
@section('deskripsi', 'Pengumpulan karya '.$lomba->judul.' untuk anggota '.$situs->nama_pendek.'.')

@section('isi')
    @php
        $tenggatWib = $lomba->tenggat_at->timezone('Asia/Jakarta');
        $labelJuara = [1 => 'Juara 1', 2 => 'Juara 2', 3 => 'Juara 3'];
    @endphp
    <section class="relative isolate overflow-hidden pb-24 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            <span class="label-mono">Lomba</span>
            <h1 class="judul-bagian mt-4">{{ $lomba->judul }}</h1>

            @if ($lomba->diumumkan() && $juara->isNotEmpty())
                <p class="mt-5 text-lg leading-relaxed text-white/70">Terima kasih untuk semua peserta. Inilah karya terpilih.</p>
                <ol class="mt-10 space-y-6">
                    @foreach ($juara as $kirimanJuara)
                        <li class="panel-kaca grid grid-cols-1 gap-6 p-6 sm:grid-cols-[200px_1fr] sm:p-8">
                            <div class="flex items-center justify-center rounded-xl bg-white/5 p-4">
                                @if ($kirimanJuara->gambar_publik)
                                    <img src="{{ $kirimanJuara->gambar_publik }}" alt="Logo karya {{ $kirimanJuara->user->namaPublik() }}" class="max-h-44 w-auto object-contain" loading="lazy">
                                @endif
                            </div>
                            <div>
                                <span class="status status--biru">{{ $labelJuara[$kirimanJuara->juara] ?? 'Juara' }}</span>
                                <h2 class="mt-3 text-2xl">{{ $kirimanJuara->user->namaPublik() }}</h2>
                                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-white/70">{{ $kirimanJuara->filosofi }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            @else
                <p class="mt-5 text-lg leading-relaxed text-white/70">
                    Unggah karyamu di sini. Kiriman hanya bisa dilihat kamu sendiri, dewan juri, dan panitia; peserta lain tidak bisa mengintip.
                </p>
                <div class="panel-kaca mt-10 space-y-4 p-6 sm:p-8">
                    <p class="flex items-center gap-2 text-white/80"><x-ikon nama="clock" class="size-5 text-merek" />
                        @if ($lomba->dibukaUntukKirim())
                            Pengumpulan ditutup {{ $tenggatWib->translatedFormat('l, j F Y') }} pukul {{ $tenggatWib->format('H.i') }} WIB.
                        @else
                            Pengumpulan karya sudah ditutup. Pemenang diumumkan di halaman ini.
                        @endif
                    </p>
                    <p class="flex items-center gap-2 text-white/80"><x-ikon nama="lock" class="size-5 text-merek" />Juri menilai tanpa melihat nama pembuat karya.</p>
                    <p class="flex items-center gap-2 text-white/80"><x-ikon nama="file-text" class="size-5 text-merek" />Wajib: logo PNG/JPG, brand guideline, screenshot workspace desain, dan filosofi logo.</p>
                    <div class="flex flex-wrap gap-3 pt-2">
                        @if ($juri)
                            <a href="{{ route('lomba.juri.index', $lomba) }}" class="tombol-utama">Halaman juri</a>
                        @elseif ($lomba->dibukaUntukKirim())
                            <a href="{{ route('lomba.kiriman', $lomba) }}" class="tombol-utama">Unggah karya</a>
                        @endif
                        <a href="{{ route('acara.show', $lomba->acara->slug) }}" class="tombol-kecil">Aturan lengkap lomba</a>
                    </div>
                </div>
            @endif
        </div>
    </section>
@endsection
