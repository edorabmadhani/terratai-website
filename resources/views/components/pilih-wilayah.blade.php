{{--
    Domisili bertingkat Provinsi → Kabupaten/Kota → Kecamatan (kode Kemendagri).
    Tanpa JavaScript tetap jalan: pilihan anak dirender server dari nilai terpilih/old(); kirim ulang memunculkan tingkat berikutnya.
    Dengan JavaScript: [data-wilayah] memuat anak dari /wilayah/{induk}.json saat induk diganti (resources/js/app.js).
--}}
@props(['kode' => null])
@php
    $kodeLama = (string) $kode;
    $provinsi = (string) old('provinsi', $kodeLama !== '' ? substr($kodeLama, 0, 2) : \App\Support\Wilayah::PROVINSI_BAWAAN);
    $kabupaten = (string) old('kabupaten', strlen($kodeLama) >= 5 ? substr($kodeLama, 0, 5) : '');
    $kecamatan = (string) old('kecamatan', strlen($kodeLama) === 8 ? $kodeLama : '');
    // Anak harus milik induknya (mis. setelah provinsi diganti tanpa JavaScript)
    $kabupaten = str_starts_with($kabupaten, $provinsi.'.') ? $kabupaten : '';
    $kecamatan = $kabupaten !== '' && str_starts_with($kecamatan, $kabupaten.'.') ? $kecamatan : '';
@endphp
<div {{ $attributes->merge(['class' => 'grid grid-cols-1 gap-5 sm:grid-cols-3']) }} data-wilayah data-url="{{ url('/wilayah') }}">
    <div class="relative sm:col-span-3" data-wilayah-cari hidden>
        <label for="cari-wilayah" class="label">Cari cepat</label>
        <div class="relative">
            <x-ikon nama="search" class="pointer-events-none absolute left-3.5 top-1/2 size-4 -translate-y-1/2 text-white/70" />
            <input id="cari-wilayah" type="search" class="input pl-10" placeholder="Ketik kecamatan, kota, atau provinsi. Contoh: Purwokerto Utara"
                autocomplete="off" role="combobox" aria-autocomplete="list" aria-expanded="false" aria-controls="hasil-wilayah" data-wilayah-masukan>
        </div>
        <ul id="hasil-wilayah" role="listbox" class="daftar-saran" data-wilayah-hasil hidden></ul>
        <p class="sr-only" aria-live="polite" data-wilayah-status></p>
    </div>
    <x-pilih nama="provinsi" label="Provinsi" :pilihan="\App\Support\Wilayah::anak(null)" :nilai="$provinsi" kosong="Pilih provinsi" wajib data-tingkat="provinsi" autocomplete="address-level1" />
    <x-pilih nama="kabupaten" label="Kabupaten/Kota" :pilihan="$provinsi !== '' ? \App\Support\Wilayah::anak($provinsi) : []" :nilai="$kabupaten" kosong="Pilih kabupaten/kota" wajib data-tingkat="kabupaten" autocomplete="address-level2" />
    <x-pilih nama="kecamatan" label="Kecamatan" :pilihan="$kabupaten !== '' ? \App\Support\Wilayah::anak($kabupaten) : []" :nilai="$kecamatan" kosong="Pilih kecamatan" wajib data-tingkat="kecamatan" autocomplete="address-level3" />
    <p class="bantuan sm:col-span-3">Di direktori publik hanya kabupaten/kota yang tampil. Kecamatan hanya dilihat pengurus untuk mengatur lokasi meetup.</p>
    <p class="galat hidden sm:col-span-3" data-wilayah-galat role="alert">Daftar wilayah gagal dimuat. Periksa koneksi, lalu pilih ulang.</p>
</div>
