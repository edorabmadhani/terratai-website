{{-- Bidang tulisan, dipakai form anggota dan form pengurus --}}
<x-bidang nama="judul" label="Judul" :nilai="$artikel->judul" wajib maxlength="140" />
<x-bidang nama="ringkasan" label="Ringkasan" tipe="textarea" rows="2" :nilai="$artikel->ringkasan" wajib maxlength="160" bantuan="70–160 karakter. Tampil di daftar blog dan hasil pencarian Google." />
<x-bidang nama="isi" label="Isi tulisan" tipe="textarea" rows="16" :nilai="$artikel->isi" wajib bantuan="Minimal 200 karakter. Format: ## subjudul, ### sub-subjudul, - daftar, 1. daftar bernomor, **tebal**, [teks](https://tautan). Pisahkan paragraf dengan baris kosong." />
<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <x-pilih nama="kategori" label="Kategori" :pilihan="collect(\App\Support\Minat::semua())->map(fn ($k) => $k['label'])->all()" :nilai="$artikel->kategori" kosong="Pilih kategori" />
    <div>
        <x-bidang nama="foto_sampul" label="{{ $artikel->foto_sampul ? 'Ganti foto sampul' : 'Foto sampul (opsional)' }}" tipe="file" accept="image/jpeg,image/png,image/webp" :bantuan="'Lanskap, JPG/PNG/WebP, maks. '.\App\Services\PemrosesFoto::maksLabel().'.'" />
    </div>
</div>
@if ($artikel->foto_sampul)
    <img src="{{ $artikel->foto_sampul }}" alt="Foto sampul saat ini" width="320" height="180" class="h-36 w-auto rounded-lg">
@endif
