@extends('layouts.app')

@section('title', 'Kemitraan | '.$situs->nama_pendek)
@section('deskripsi', 'Ajak '.$situs->nama_komunitas.' mengisi kelas, workshop, atau acara bersama di kampus, sekolah, UMKM, atau instansimu. Ajukan lewat form ini.')

@php
    $bentuk = [
        ['presentation', 'Kelas & workshop', 'Pemateri komunitas mengisi kelas AI untuk mahasiswa, guru, karyawan, atau pelaku UMKM di tempatmu.'],
        ['calendar-days', 'Acara bersama', 'Seminar, lomba, atau hackathon yang diselenggarakan bersama komunitas.'],
        ['building-2', 'Penyedia tempat', 'Ruang kelas, aula, atau kafe untuk meetup rutin komunitas.'],
        ['hand-heart', 'Sponsor & dukungan', 'Dukungan konsumsi, perangkat, atau hadiah untuk kegiatan komunitas.'],
    ];
@endphp

@section('isi')
    <section class="relative isolate overflow-hidden pb-24 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto grid max-w-6xl grid-cols-1 gap-12 px-4 sm:px-6 lg:grid-cols-12">
            <div class="lg:col-span-5">
                <p class="label-mono">Kemitraan</p>
                <h1 class="judul-bagian mt-3">Belajar AI bareng di tempatmu</h1>
                <p class="mt-5 leading-relaxed text-white/70">Untuk kampus, sekolah, UMKM, instansi, perusahaan, dan penyedia tempat. Ceritakan kebutuhanmu, pengurus akan menghubungi lewat email atau WhatsApp.</p>
                <ul class="mt-10 space-y-4">
                    @foreach ($bentuk as [$ikonB, $judulB, $ketB])
                        <li class="flex gap-4">
                            <span class="grid size-10 shrink-0 place-items-center rounded-xl bg-white/5 text-merek"><x-ikon :nama="$ikonB" class="size-5" /></span>
                            <span><span class="block text-white">{{ $judulB }}</span><span class="block text-sm text-white/70">{{ $ketB }}</span></span>
                        </li>
                    @endforeach
                </ul>
            </div>

            <div class="lg:col-span-7">
                @if (session('terkirim'))
                    <div class="panel-kaca p-8 text-center sm:p-10" role="status">
                        <x-ikon nama="circle-check" class="mx-auto size-10 text-emerald-300" />
                        <h2 class="mt-5 text-3xl">Pengajuan terkirim</h2>
                        <p class="mt-3 text-white/70">Terima kasih. Pengurus akan menghubungimu dalam beberapa hari kerja lewat kontak yang kamu tulis.</p>
                        <a href="{{ route('beranda') }}" class="tombol-kedua mt-8">Kembali ke beranda</a>
                    </div>
                @else
                    <form method="POST" action="{{ route('kemitraan.kirim') }}" class="panel-kaca relative space-y-5 p-6 sm:p-8" novalidate>
                        @csrf
                        @include('partials.flash')
                        {{-- Anti-spam: jejak waktu terenkripsi + honeypot (bidang yang hanya diisi bot) --}}
                        <input type="hidden" name="jejak" value="{{ $jejak }}">
                        <div class="madu" aria-hidden="true">
                            <label for="situs_web">Jangan diisi</label>
                            <input id="situs_web" name="situs_web" type="text" tabindex="-1" autocomplete="off">
                        </div>

                        <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                            <x-bidang nama="nama" label="Nama kamu" wajib maxlength="100" autocomplete="name" />
                            <x-bidang nama="lembaga" label="Nama lembaga / usaha" wajib maxlength="150" autocomplete="organization" />
                            <x-pilih nama="jenis_lembaga" label="Jenis lembaga" :pilihan="\App\Models\PermintaanKemitraan::JENIS_LEMBAGA" kosong="Pilih jenis" wajib />
                            <x-bidang nama="email" label="Email" tipe="email" wajib maxlength="150" autocomplete="email" />
                            <x-bidang class="sm:col-span-2" nama="wa" label="Nomor WhatsApp (opsional)" tipe="tel" inputmode="tel" autocomplete="tel" placeholder="081234567890" />
                        </div>

                        <div>
                            <p class="label">Bentuk kerja sama <span class="text-merek" aria-hidden="true">*</span></p>
                            <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                                @foreach (\App\Models\PermintaanKemitraan::KEBUTUHAN as $nilaiK => $labelK)
                                    <label class="pilihan"><input type="checkbox" name="kebutuhan[]" value="{{ $nilaiK }}" @checked(in_array($nilaiK, old('kebutuhan', []), true))>{{ $labelK }}</label>
                                @endforeach
                            </div>
                            @error('kebutuhan')<p class="galat">{{ $message }}</p>@enderror
                        </div>

                        <x-bidang nama="pesan" label="Ceritakan kebutuhanmu" tipe="textarea" rows="5" wajib maxlength="2000" bantuan="Peserta (siapa & berapa orang), perkiraan waktu, tempat, dan topik yang diinginkan." />

                        <label class="pilihan"><input type="checkbox" name="setuju" value="1" @checked(old('setuju')) required>
                            <span>Saya setuju data ini dipakai pengurus untuk menghubungi saya soal kemitraan (<a href="{{ route('privasi') }}" class="tautan" target="_blank">kebijakan privasi</a>).</span></label>
                        @error('setuju')<p class="galat">{{ $message }}</p>@enderror

                        <button type="submit" class="tombol-beam w-full"><span>Kirim pengajuan <x-ikon nama="arrow-right" class="size-4" /></span></button>
                    </form>
                @endif
            </div>
        </div>
    </section>
@endsection
