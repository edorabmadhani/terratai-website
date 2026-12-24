@extends('layouts.app')

@section('title', $kiriman->kode().' | Penilaian juri')

@section('isi')
    @php
        $urutJenis = [];
        $terkunci = $lomba->kurasi_dikunci_at !== null;
    @endphp
    <section class="pb-24 pt-32 sm:pt-40">
        <div class="mx-auto max-w-4xl px-4 sm:px-6">
            <a href="{{ route('lomba.juri.index', $lomba) }}" class="inline-flex items-center gap-1.5 text-sm text-white/70 hover:text-white">
                <x-ikon nama="chevron-right" class="size-4 rotate-180" />Semua karya
            </a>
            <h1 class="mt-4 text-3xl">{{ $kiriman->kode() }}</h1>

            <div class="mt-6">@include('partials.flash')</div>

            <div class="panel-kaca mt-6 p-6">
                <h2 class="text-lg">Berkas</h2>
                <ul class="mt-4 grid grid-cols-1 gap-3 sm:grid-cols-2" data-galeri>
                    @foreach ($berkas as $berkasJuri)
                        @php
                            $urutJenis[$berkasJuri->jenis] = ($urutJenis[$berkasJuri->jenis] ?? 0) + 1;
                            $namaTampil = $berkasJuri->namaAnonim($urutJenis[$berkasJuri->jenis]);
                        @endphp
                        @php
                            $labelJenis = \App\Models\BerkasKiriman::JENIS[$berkasJuri->jenis];
                            $pdf = $berkasJuri->ekstensi() === 'pdf';
                            $bergambar = $berkasJuri->pratinjau || $berkasJuri->ekstensi() === 'svg';
                            // Lightbox memuat gambar: PDF memakai pratinjau halaman 1, PNG/JPG/SVG memakai tautan biasa
                            $urlGambar = $pdf ? route('lomba.berkas.lihat', [$lomba, $berkasJuri, 'pratinjau' => 1]) : route('lomba.berkas.lihat', [$lomba, $berkasJuri]);
                        @endphp
                        <li class="rounded-lg border border-white/10 p-3">
                            <a href="{{ $bergambar ? $urlGambar : route('lomba.berkas.lihat', [$lomba, $berkasJuri]) }}" target="_blank" rel="noopener" class="block hover:text-merek"
                                @if ($bergambar) data-foto="{{ $namaTampil }}" @endif>
                                @if ($berkasJuri->pratinjau)
                                    <img src="{{ route('lomba.berkas.lihat', [$lomba, $berkasJuri, 'pratinjau' => 1]) }}" alt="{{ $labelJenis }} {{ $kiriman->kode() }}"
                                        class="mx-auto max-h-56 w-auto rounded bg-white/5 object-contain" loading="lazy">
                                @elseif ($berkasJuri->ekstensi() === 'svg')
                                    <img src="{{ route('lomba.berkas.lihat', [$lomba, $berkasJuri]) }}" alt="{{ $labelJenis }} {{ $kiriman->kode() }}"
                                        class="mx-auto max-h-56 w-auto rounded bg-white/5 object-contain" loading="lazy">
                                @else
                                    <x-ikon nama="file-text" class="mx-auto size-12 text-white/70" />
                                @endif
                                <span class="mt-2 block text-center text-sm">{{ $namaTampil }}</span>
                                <span class="block text-center text-xs text-white/70">{{ $labelJenis }}</span>
                            </a>
                            @if ($pdf)
                                <div class="mt-2 flex justify-center gap-2">
                                    <a href="{{ route('lomba.berkas.lihat', [$lomba, $berkasJuri, 'baca' => 1]) }}" class="tombol-kecil" target="_blank" rel="noopener" data-buka-pdf="{{ $namaTampil }}">Buka PDF</a>
                                    <a href="{{ route('lomba.berkas.lihat', [$lomba, $berkasJuri]) }}" class="tombol-kecil">Unduh</a>
                                </div>
                            @endif
                        </li>
                    @endforeach
                </ul>
                @include('partials.lightbox', ['labelLightbox' => 'Pratinjau karya'])
                @include('partials.penampil-pdf')
            </div>

            <div class="panel-kaca mt-4 p-6">
                <h2 class="text-lg">Filosofi logo</h2>
                <p class="mt-3 whitespace-pre-line text-sm leading-relaxed text-white/75">{{ $kiriman->filosofi }}</p>
            </div>

            <form method="POST" action="{{ route('lomba.juri.simpan', [$lomba, $kiriman->nomor]) }}" class="panel-kaca mt-4 space-y-6 p-6">
                @csrf
                <h2 class="text-lg">Nilai kamu</h2>
                @error('skor')
                    <p class="galat">{{ $message }}</p>
                @enderror
                @forelse ($lomba->kriteria ?? [] as $kriteriaJuri)
                    @php $kunciSkor = 'skor.'.$kriteriaJuri['kode']; @endphp
                    <div>
                        <label for="skor-{{ $kriteriaJuri['kode'] }}" class="label">{{ $kriteriaJuri['nama'] }} <span class="text-white/70">({{ $kriteriaJuri['bobot'] }}%)</span></label>
                        <p class="bantuan">{{ $kriteriaJuri['fokus'] ?? '' }}</p>
                        <select id="skor-{{ $kriteriaJuri['kode'] }}" name="skor[{{ $kriteriaJuri['kode'] }}]" class="input mt-2 w-32" required @disabled($terkunci)>
                            <option value="">Pilih</option>
                            @for ($angka = 1; $angka <= $kriteriaJuri['maks']; $angka++)
                                <option value="{{ $angka }}" @selected((int) old($kunciSkor, $nilaiSaya?->skor[$kriteriaJuri['kode']] ?? 0) === $angka)>{{ $angka }}</option>
                            @endfor
                        </select>
                        @error($kunciSkor)
                            <p class="galat">{{ $message }}</p>
                        @enderror
                    </div>
                @empty
                    <p class="text-white/70">Format penilaian belum diatur panitia.</p>
                @endforelse
                <x-bidang nama="catatan" label="Catatan (opsional, hanya terlihat panitia)" tipe="textarea" rows="3" :nilai="$nilaiSaya?->catatan" maxlength="2000" :disabled="$terkunci" />
                <div class="flex flex-wrap items-center gap-3">
                    @unless ($terkunci)
                        <button type="submit" class="tombol-utama">Simpan nilai</button>
                    @endunless
                    @if ($sebelumnya)
                        <a href="{{ route('lomba.juri.nilai', [$lomba, $sebelumnya]) }}" class="tombol-kecil">Karya sebelumnya</a>
                    @endif
                    @if ($berikutnya)
                        <a href="{{ route('lomba.juri.nilai', [$lomba, $berikutnya]) }}" class="tombol-kecil">Karya berikutnya</a>
                    @endif
                </div>
            </form>
        </div>
    </section>
@endsection
