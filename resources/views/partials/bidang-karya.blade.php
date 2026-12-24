{{-- Isian karya, dipakai form anggota (saya.karya.form) dan form pengurus (admin.karya.form). --}}
<x-bidang nama="judul" label="Judul karya" :nilai="$karya->judul" wajib maxlength="120" />
<x-bidang nama="ringkasan" label="Ringkasan" tipe="textarea" rows="2" :nilai="$karya->ringkasan" wajib maxlength="200" bantuan="20–200 karakter. Tampil di kartu etalase." />
<x-bidang nama="deskripsi" label="Cerita lengkap (opsional)" tipe="textarea" rows="8" :nilai="$karya->deskripsi" maxlength="5000" bantuan="Format: ## subjudul, - daftar, **tebal**, [teks](https://tautan)." />
<div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
    <x-bidang nama="tautan" label="Tautan (opsional)" tipe="url" :nilai="$karya->tautan" placeholder="https://" bantuan="Demo, repo, atau video." />
    <x-pilih nama="kategori" label="Kategori" :pilihan="collect(\App\Support\Minat::semua())->map(fn ($k) => $k['label'])->all()" :nilai="$karya->kategori" kosong="Pilih kategori" />
</div>
<div>
    @if ($karya->foto)
        <img src="{{ $karya->foto }}" alt="Foto karya saat ini" width="240" height="160" class="mb-3 h-32 w-auto rounded-lg">
    @endif
    <x-bidang nama="foto" label="{{ $karya->foto ? 'Ganti foto (opsional)' : 'Foto / screenshot (opsional)' }}" tipe="file" accept="image/jpeg,image/png,image/webp" :bantuan="'JPG/PNG/WebP, maks. '.\App\Services\PemrosesFoto::maksLabel().'.'" />
</div>
