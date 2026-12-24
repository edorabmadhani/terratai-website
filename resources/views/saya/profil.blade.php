@extends('layouts.saya')

@section('title', ($awal ? 'Lengkapi profil' : 'Profil & privasi').' | '.$situs->nama_pendek)

@php
    $u = $user;
    $minatLama = old('minat', $minatSaya);
    $prioritasLama = old('prioritas', $prioritasSaya);
    $toolsLama = old('tools', $u->tools ?? []);
    $hariLama = old('hari', $u->hari ?? []);
    $waktuLama = old('waktu', $u->waktu ?? []);
    $usiaLama = old('rentang_usia', $u->rentang_usia);
@endphp

@section('isi-saya')
    <header class="mb-10 max-w-2xl">
        <p class="label-mono">{{ $awal ? 'Langkah terakhir' : 'Profil' }}</p>
        <h1 class="judul-bagian mt-3">{{ $awal ? 'Kenalan dulu, yuk' : 'Profil & privasi' }}</h1>
        <p class="mt-4 leading-relaxed text-white/70">
            @if ($awal)
                Sekitar 3 menit. Jawabanmu dipakai pengurus untuk menyusun tema meetup sesuai minat dan level anggota.
            @else
                Ubah jawaban survei dan pilihan privasi kapan saja.
            @endif
        </p>
    </header>

    @if ($awal && $user->menungguKonfirmasi())
        <div class="pesan pesan--info mb-8">
            <x-ikon nama="circle-check" class="size-5" />
            <p>Jawaban Google Form survei yang kamu isi pada {{ $user->diimpor_at->translatedFormat('j F Y') }} sudah kami masukkan. Cek sebentar, lengkapi yang kosong, lalu centang persetujuan privasi di bagian bawah.@if ($user->tampil_di_direktori) Profilmu sudah tampil di <a href="{{ route('anggota.index') }}" class="tautan" target="_blank">direktori anggota</a> (nama, profesi, domisili, minat). Kalau tidak mau, hilangkan centang &ldquo;Tampilkan profil saya&rdquo; di bagian Privasi.@endif</p>
        </div>
    @endif

    <form method="POST" action="{{ $awal ? route('saya.profil.simpan-awal') : route('saya.profil.update') }}" class="space-y-8" novalidate>
        @csrf
        @unless ($awal) @method('PUT') @endunless

        {{-- Langkah 1 --}}
        <fieldset class="panel-kaca p-6 sm:p-8">
            <legend class="sr-only">Data diri</legend>
            <p class="tabular-nums text-xs text-merek">01 / Data diri</p>
            <div class="mt-6 grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-bidang nama="nama" label="Nama lengkap" :nilai="$u->nama" wajib autocomplete="name" maxlength="100" />
                <x-bidang nama="nama_sertifikat" label="Nama di sertifikat" :nilai="$u->nama_sertifikat ?? $u->nama" wajib maxlength="120" bantuan="Boleh dengan gelar. Dicetak persis seperti ini." />
                <x-bidang nama="wa" label="Nomor WhatsApp" tipe="tel" :nilai="$u->wa ? '0'.substr($u->wa, 2) : null" wajib inputmode="tel" autocomplete="tel" placeholder="081234567890" bantuan="Untuk info meetup. Tidak pernah tampil publik." />
                <x-bidang nama="instagram" label="Instagram (opsional)" :nilai="$u->instagram ? '@'.$u->instagram : null" placeholder="@namakamu" />
                <x-pilih nama="profesi" label="Profesi / kesibukan utama" :pilihan="\App\Support\Survei::PROFESI" :nilai="$u->profesi" kosong="Pilih profesi" wajib />
                <fieldset class="sm:col-span-2">
                    <legend class="label mb-2">Domisili</legend>
                    <x-pilih-wilayah :kode="$u->kode_wilayah" />
                </fieldset>
            </div>

            <div class="mt-6">
                <p class="label">Usia <span class="text-merek" aria-hidden="true">*</span></p>
                <div class="mt-2 grid grid-cols-2 gap-2 sm:grid-cols-5" role="radiogroup" aria-label="Usia">
                    @foreach (\App\Support\Survei::USIA as $usia)
                        <label class="pilihan"><input type="radio" name="rentang_usia" value="{{ $usia }}" @checked($usiaLama === $usia) required>{{ $usia }}</label>
                    @endforeach
                </div>
                @error('rentang_usia')<p class="galat">{{ $message }}</p>@enderror
            </div>

            <div class="mt-5 rounded-xl border border-amber-300/25 bg-amber-300/[0.06] p-5" data-tampil-jika="rentang_usia={{ \App\Support\Survei::DI_BAWAH_18 }}">
                <p class="text-sm text-amber-100">Untuk anggota di bawah 18 tahun, data pribadi hanya boleh diproses dengan persetujuan orang tua/wali. Profilmu tidak akan tampil di direktori publik.</p>
                <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2">
                    <x-bidang nama="nama_wali" label="Nama orang tua/wali" :nilai="$u->nama_wali" maxlength="100" />
                </div>
                <label class="pilihan mt-4"><input type="checkbox" name="setuju_wali" value="1" @checked(old('setuju_wali', $u->setuju_wali_at !== null))>Orang tua/wali saya sudah membaca kebijakan privasi dan menyetujui saya bergabung.</label>
                @error('setuju_wali')<p class="galat">{{ $message }}</p>@enderror
            </div>

            <x-bidang class="mt-6" nama="bio" label="Bio singkat (opsional)" tipe="textarea" :nilai="$u->bio" maxlength="300" rows="3" bantuan="Tampil di profil publik jika kamu memilih tampil di direktori." />
        </fieldset>

        {{-- Langkah 2 --}}
        <fieldset class="panel-kaca p-6 sm:p-8">
            <legend class="sr-only">Minat dan level</legend>
            <p class="tabular-nums text-xs text-merek">02 / Minat & level</p>
            <p class="mt-3 text-sm text-white/70">Centang hanya kategori yang <strong class="text-white/80">benar-benar ingin kamu pelajari</strong>, lalu pilih levelmu di kategori itu. Tidak perlu mencentang semuanya.</p>
            <p class="mt-2 text-xs text-white/70"><strong>Pemula</strong>: baru coba atau belum pernah. <strong>Menengah</strong>: rutin pakai, ingin lebih jago. <strong>Lanjut</strong>: sudah bikin sesuatu, mengajar, atau paham teknisnya.</p>

            <div class="mt-6 divide-y divide-white/[0.06] rounded-xl border border-white/[0.06]">
                @foreach (\App\Support\Minat::semua() as $slugMinat => $kat)
                    @php
                        $levelLama = $minatLama[$slugMinat] ?? 'tidak';
                    @endphp
                    <div class="grid grid-cols-1 gap-3 p-4 md:grid-cols-[1fr_auto] md:items-center" data-minat-baris>
                        <label class="flex cursor-pointer items-center gap-3 text-sm text-white">
                            {{-- Kosong = tidak minat (kotak centang yang tidak dicentang tidak terkirim) --}}
                            <input type="hidden" name="minati[{{ $slugMinat }}]" value="0">
                            <input type="checkbox" name="minati[{{ $slugMinat }}]" value="1" class="size-4 accent-merek" @checked($levelLama !== 'tidak')>
                            <x-ikon :nama="$kat['ikon']" class="size-4 text-merek" />{{ $kat['label'] }}
                        </label>
                        <div class="grid grid-cols-3 gap-1.5" role="radiogroup" aria-label="Level {{ $kat['label'] }}" data-minat-level>
                            @foreach (\App\Support\Minat::LEVEL as $nilaiLevel => $labelLevel)
                                <label class="pilihan !min-h-9 justify-center !px-2 !py-1.5 text-center text-xs"><input type="radio" class="sr-only" name="minat[{{ $slugMinat }}]" value="{{ $nilaiLevel }}" @checked($levelLama === $nilaiLevel)>{{ $labelLevel }}</label>
                            @endforeach
                        </div>
                    </div>
                @endforeach
            </div>
            @error('minat')<p class="galat">{{ $message }}</p>@enderror
            @if ($errors->has('minat.*'))<p class="galat">{{ $errors->first('minat.*') }}</p>@endif

            <div class="mt-8">
                <p class="label">Dari semua kategori, mana yang PALING ingin kamu ikuti? <span class="text-white/70">(maksimal 3)</span></p>
                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3" data-maks-pilih="3">
                    @foreach (\App\Support\Minat::semua() as $slugMinat => $kat)
                        <label class="pilihan"><input type="checkbox" name="prioritas[]" value="{{ $slugMinat }}" @checked(in_array($slugMinat, $prioritasLama, true))>{{ $kat['label'] }}</label>
                    @endforeach
                </div>
                @error('prioritas')<p class="galat">{{ $message }}</p>@enderror
                @error('prioritas.*')<p class="galat">{{ $message }}</p>@enderror
            </div>

            <div class="mt-8">
                <p class="label">Tools AI yang sudah pernah kamu pakai</p>
                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2 lg:grid-cols-3">
                    @foreach (\App\Support\Survei::TOOLS as $tool)
                        <label class="pilihan"><input type="checkbox" name="tools[]" value="{{ $tool }}" @checked(in_array($tool, $toolsLama, true))>{{ $tool }}</label>
                    @endforeach
                </div>
            </div>

            <div class="mt-8 grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-bidang nama="topik_lain" label="Topik AI lain yang ingin dipelajari (opsional)" tipe="textarea" :nilai="$u->topik_lain" maxlength="300" rows="3" />
                <x-bidang nama="harapan" label="Apa harapanmu bergabung di komunitas ini?" tipe="textarea" :nilai="$u->harapan" wajib maxlength="500" rows="3" />
            </div>
        </fieldset>

        {{-- Langkah 3 --}}
        <fieldset class="panel-kaca p-6 sm:p-8">
            <legend class="sr-only">Preferensi meetup</legend>
            <p class="tabular-nums text-xs text-merek">03 / Preferensi meetup</p>

            <div class="mt-6">
                <p class="label">Format meetup yang kamu suka <span class="text-merek" aria-hidden="true">*</span></p>
                <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-3">
                    @foreach (\App\Support\Survei::FORMAT as $nilaiFormat => $labelFormat)
                        <label class="pilihan"><input type="radio" name="format_meetup" value="{{ $nilaiFormat }}" @checked(old('format_meetup', $u->format_meetup) === $nilaiFormat)>{{ $labelFormat }}</label>
                    @endforeach
                </div>
                @error('format_meetup')<p class="galat">{{ $message }}</p>@enderror
            </div>

            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <p class="label">Hari yang paling memungkinkan <span class="text-merek" aria-hidden="true">*</span></p>
                    <div class="mt-2 grid grid-cols-2 gap-2">
                        @foreach (\App\Support\Survei::HARI as $hari)
                            <label class="pilihan"><input type="checkbox" name="hari[]" value="{{ $hari }}" @checked(in_array($hari, $hariLama, true))>{{ $hari }}</label>
                        @endforeach
                    </div>
                    @error('hari')<p class="galat">{{ $message }}</p>@enderror
                </div>
                <div>
                    <p class="label">Waktu yang paling memungkinkan <span class="text-merek" aria-hidden="true">*</span></p>
                    <div class="mt-2 grid grid-cols-1 gap-2 sm:grid-cols-2">
                        @foreach (\App\Support\Survei::WAKTU as $waktu)
                            <label class="pilihan"><input type="checkbox" name="waktu[]" value="{{ $waktu }}" @checked(in_array($waktu, $waktuLama, true))>{{ $waktu }}</label>
                        @endforeach
                    </div>
                    @error('waktu')<p class="galat">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="mt-6 grid grid-cols-1 gap-6 md:grid-cols-2">
                <div>
                    <p class="label">Bersedia jadi pemateri atau mentor? <span class="text-merek" aria-hidden="true">*</span></p>
                    <div class="mt-2 space-y-2">
                        @foreach (\App\Support\Survei::KESEDIAAN_PEMATERI as $nilaiK => $labelK)
                            <label class="pilihan"><input type="radio" name="bersedia_pemateri" value="{{ $nilaiK }}" @checked(old('bersedia_pemateri', $u->bersedia_pemateri) === $nilaiK)>{{ $labelK }}</label>
                        @endforeach
                    </div>
                    @error('bersedia_pemateri')<p class="galat">{{ $message }}</p>@enderror
                    <x-bidang class="mt-3" nama="topik_pemateri" label="Topik yang bisa kamu bawakan (opsional)" :nilai="$u->topik_pemateri" maxlength="160" />
                </div>
                <div>
                    <p class="label">Bersedia jadi pengurus komunitas? <span class="text-merek" aria-hidden="true">*</span></p>
                    <div class="mt-2 space-y-2">
                        @foreach (\App\Support\Survei::KESEDIAAN_PENGURUS as $nilaiK => $labelK)
                            <label class="pilihan"><input type="radio" name="bersedia_pengurus" value="{{ $nilaiK }}" @checked(old('bersedia_pengurus', $u->bersedia_pengurus) === $nilaiK)>{{ $labelK }}</label>
                        @endforeach
                    </div>
                    @error('bersedia_pengurus')<p class="galat">{{ $message }}</p>@enderror
                </div>
            </div>
        </fieldset>

        {{-- Privasi --}}
        <fieldset class="panel-kaca p-6 sm:p-8">
            <legend class="sr-only">Privasi</legend>
            <p class="tabular-nums text-xs text-merek">Privasi</p>
            <div class="mt-5 space-y-3">
                <label class="pilihan"><input type="checkbox" name="tampil_di_direktori" value="1" @checked(old('tampil_di_direktori', $u->tampil_di_direktori))>
                    <span>Tampilkan profil saya di <a href="{{ route('anggota.index') }}" class="tautan" target="_blank">direktori anggota</a> (nama, foto, kabupaten/kota, profesi, bio, minat). Nomor WA, email, dan usia tidak pernah tampil.</span></label>
                <label class="pilihan"><input type="checkbox" name="tampil_instagram" value="1" @checked(old('tampil_instagram', $u->tampil_instagram))>Tampilkan Instagram saya di profil publik.</label>
                <label class="pilihan"><input type="checkbox" name="terima_siaran" value="1" @checked(old('terima_siaran', $u->tolak_siaran_at === null))>
                    <span>Terima email siaran dari pengurus untuk semua anggota (info kegiatan dan pengumuman komunitas). <span class="block text-xs text-white/70">Email tagihan, acara yang kamu ikuti, dan sertifikat tetap dikirim.</span></span></label>
                @if ($awal)
                    <label class="pilihan"><input type="checkbox" name="setuju_privasi" value="1" @checked(old('setuju_privasi')) required>
                        <span>Saya sudah membaca dan menyetujui <a href="{{ route('privasi') }}" class="tautan" target="_blank">kebijakan privasi</a>. <span class="text-merek" aria-hidden="true">*</span></span></label>
                    @error('setuju_privasi')<p class="galat">{{ $message }}</p>@enderror
                @endif
            </div>
        </fieldset>

        <div class="flex flex-col-reverse gap-4 sm:flex-row sm:items-center sm:justify-between">
            @unless ($awal)
                <a href="{{ route('saya.hapus') }}" class="inline-flex min-h-11 items-center text-sm text-white/70 hover:text-red-300">Hapus akun saya</a>
            @else
                <span></span>
            @endunless
            <button type="submit" class="tombol-utama">{{ $awal ? 'Selesai & gabung' : 'Simpan profil' }} <x-ikon nama="arrow-right" class="size-4" /></button>
        </div>
    </form>
@endsection
