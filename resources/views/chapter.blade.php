@extends('layouts.app')

@section('title', 'Buka Chapter di Daerahmu | '.$situs->nama_pendek)
@section('deskripsi', 'Cara membuka chapter '.$situs->nama_komunitas.' di kabupaten atau kotamu: kumpulkan peminat, siapkan kegiatan pertama, lalu ajukan ke pengurus pusat di Banyumas.')

@php
    $langkahChapter = [
        ['Jadi anggota dulu', 'Gabung gratis dan lengkapi profil, termasuk kabupaten atau kotamu.'],
        ['Kumpulkan teman sedaerah', 'Cari beberapa orang yang mau belajar AI dan bersedia ikut mengurus kegiatan.'],
        ['Siapkan kegiatan pertama', 'Cukup satu meetup kecil: tentukan tema, tempat, dan perkiraan tanggalnya.'],
        ['Ajukan ke pengurus pusat', 'Pengurus di Banyumas meninjau pengajuan dan menghubungimu untuk langkah berikutnya.'],
    ];
@endphp

@section('isi')
    <div class="mx-auto max-w-3xl px-4 pb-20 pt-28 sm:px-6">
        <h1 class="judul-bagian">Buka chapter {{ $situs->nama_pendek }} di daerahmu</h1>
        <p class="mt-5 text-lg leading-relaxed text-white/75">{{ $situs->nama_pendek }} berpusat di Banyumas dan ingin tumbuh di daerah lain. Chapter adalah komunitas Terratai di satu kabupaten atau kota, dan dimulai dari anggota yang mau bergerak di kotanya sendiri.</p>
        <ol class="mt-10">
            @foreach ($langkahChapter as $i => [$namaLangkah, $ketLangkah])
                <li class="flex gap-5 border-t border-white/15 py-6">
                    <span class="w-6 shrink-0 font-judul text-2xl font-bold text-aksen" aria-hidden="true">{{ $i + 1 }}</span>
                    <div>
                        <h2 class="text-xl">{{ $namaLangkah }}</h2>
                        <p class="mt-1.5 leading-relaxed text-white/75">{{ $ketLangkah }}</p>
                    </div>
                </li>
            @endforeach
        </ol>

        @if ($daftarChapter->isNotEmpty())
            <section class="mt-12" aria-labelledby="judul-chapter-aktif">
                <h2 id="judul-chapter-aktif" class="judul-bagian">Chapter yang sudah berjalan</h2>
                <ul class="mt-6">
                    @foreach ($daftarChapter as $chapterItem)
                        <li class="flex items-center gap-3 border-t border-white/15 py-4"><x-ikon nama="map-pin" class="size-5 shrink-0 text-aksen" /><span><span class="font-semibold text-white">{{ $chapterItem->namaDaerah() }}</span>, {{ $chapterItem->namaProvinsi() }}</span></li>
                    @endforeach
                </ul>
            </section>
        @endif

        <section id="ajukan" class="mt-12 border-t border-white/15 pt-10" aria-labelledby="judul-ajukan">
            <h2 id="judul-ajukan" class="judul-bagian">Ajukan chapter</h2>
            @if ($pengajuanku)
                <div class="pesan pesan--info mt-6">Pengajuanmu untuk {{ $pengajuanku->namaDaerah() }}: <strong>{{ $pengajuanku->statusLabel() }}</strong>.@if ($pengajuanku->pesan) Pesan pengurus: {{ $pengajuanku->pesan }}@endif</div>
            @endif
            @if (auth()->guest())
                <p class="mt-4 leading-relaxed text-white/75">Formulirnya terbuka untuk anggota berusia 18 tahun ke atas. Gabung atau masuk dulu, lalu kembali ke halaman ini.</p>
                <div class="mt-6 flex flex-wrap gap-3">
                    <a href="{{ route('gabung') }}" class="tombol-beam">Gabung Gratis</a>
                    <a href="{{ route('masuk') }}" class="tombol-kedua">Masuk</a>
                </div>
            @elseif (! $bolehMengajukan)
                <p class="mt-4 leading-relaxed text-white/75">Lengkapi profilmu dulu agar pengurus bisa menghubungimu.</p>
                <a href="{{ route('gabung') }}" class="tombol-beam mt-6">Lengkapi profil</a>
            @elseif (auth()->user()->diBawah18())
                <p class="mt-4 leading-relaxed text-white/75">Pengaju chapter harus berusia 18 tahun ke atas. Ajak kakak, guru, atau orang tuamu untuk mengajukan.</p>
            @elseif ($pengajuanku?->status !== 'diajukan')
                <form method="POST" action="{{ route('chapter.ajukan') }}" class="mt-6 space-y-5">
                    @csrf
                    <div>
                        <label for="f-kode_wilayah" class="label">Kabupaten atau kota<span class="text-merek" aria-hidden="true"> *</span></label>
                        <select id="f-kode_wilayah" name="kode_wilayah" class="input" required @error('kode_wilayah') aria-invalid="true" aria-describedby="galat-daerah" @enderror>
                            <option value="">Pilih daerah</option>
                            @foreach ($pilihanDaerah as $namaProvinsi => $kabupaten)
                                <optgroup label="{{ $namaProvinsi }}">
                                    @foreach ($kabupaten as $kodeKab => $namaKab)
                                        <option value="{{ $kodeKab }}" @selected(old('kode_wilayah') === (string) $kodeKab)>{{ $namaKab }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                        @error('kode_wilayah')<p id="galat-daerah" class="galat">{{ $message }}</p>@enderror
                    </div>
                    <x-bidang nama="jumlah_peminat" label="Perkiraan jumlah peminat" tipe="number" min="1" max="10000" wajib bantuan="Termasuk kamu. Perkiraan saja." />
                    <x-bidang nama="alasan" label="Kenapa chapter ini perlu ada?" tipe="textarea" rows="4" wajib minlength="20" maxlength="1500" />
                    <x-bidang nama="rencana" label="Rencana kegiatan pertama" tipe="textarea" rows="4" wajib minlength="20" maxlength="1500" bantuan="Tema, tempat, dan perkiraan waktunya." />
                    <button type="submit" class="tombol-beam">Kirim pengajuan</button>
                </form>
            @endif
            <p class="mt-8 text-white/75">Ada pertanyaan dulu? <a href="{{ route('pengurus') }}" class="tautan">Hubungi pengurus pusat</a>.</p>
        </section>
    </div>
@endsection
