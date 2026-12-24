@extends('layouts.admin')

@section('title', $acara->exists ? 'Ubah acara' : 'Acara baru')

@section('isi')
    @php
        $formatWaktu = fn ($w) => $w?->format('Y-m-d\TH:i');
    @endphp
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">{{ $acara->exists ? 'Ubah acara' : 'Acara baru' }}</h1>
        @if ($acara->exists)
            <a href="{{ route('admin.peserta.index', $acara) }}" class="tombol-kecil">Peserta & sertifikat</a>
        @endif
    </div>

    <form method="POST" action="{{ $acara->exists ? route('admin.acara.update', $acara) : route('admin.acara.store') }}" enctype="multipart/form-data" class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-3" data-batas-kirim="{{ 7 * 1024 }}">
        @csrf
        @if ($acara->exists) @method('PUT') @endif
        <div class="panel-kaca space-y-5 p-6 xl:col-span-2">
            <x-bidang nama="judul" label="Judul" :nilai="$acara->judul" wajib maxlength="120" />
            <x-bidang nama="ringkasan" label="Ringkasan" tipe="textarea" rows="2" :nilai="$acara->ringkasan" wajib maxlength="200" bantuan="30–200 karakter. Tampil di kartu acara dan Google." />
            <x-bidang nama="deskripsi" label="Deskripsi" tipe="textarea" rows="10" :nilai="$acara->deskripsi" bantuan="Format: ## subjudul, - daftar, **tebal**, [teks](https://tautan)." />
            <x-bidang nama="pemateri" label="Pemateri" tipe="textarea" rows="3" :nilai="$pemateriTeks" bantuan="Satu baris per pemateri: Nama | Topik | email anggota (opsional, agar dapat sertifikat di dasbor)." />
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-bidang nama="mulai_at" label="Mulai" tipe="datetime-local" :nilai="$formatWaktu($acara->mulai_at)" wajib />
                <x-bidang nama="selesai_at" label="Selesai" tipe="datetime-local" :nilai="$formatWaktu($acara->selesai_at)" wajib />
            </div>
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-3">
                <x-pilih nama="format" label="Format" :pilihan="\App\Models\Acara::FORMAT" :nilai="$acara->format" wajib />
                <x-pilih nama="kategori" label="Kategori" :pilihan="collect(\App\Support\Minat::semua())->map(fn ($k) => $k['label'])->all()" :nilai="$acara->kategori" kosong="—" />
                <x-pilih nama="level" label="Level" :pilihan="\App\Support\Minat::LEVEL" :nilai="$acara->level" kosong="Semua level" />
            </div>
            <x-pilih nama="program_id" label="Bagian dari program" :pilihan="\App\Models\Program::orderBy('urutan')->pluck('nama', 'id')->all()" :nilai="$acara->program_id" kosong="Tidak termasuk program" />
            <x-bidang nama="lokasi" label="Lokasi (offline/hybrid)" :nilai="$acara->lokasi" maxlength="200" />
            <div class="grid grid-cols-1 gap-5 sm:grid-cols-2">
                <x-bidang nama="peta_url" label="Tautan Google Maps" tipe="url" :nilai="$acara->peta_url" placeholder="https://maps.app.goo.gl/…" />
                <x-bidang nama="tautan_online" label="Tautan Zoom/Meet (online/hybrid)" tipe="url" :nilai="$acara->tautan_online" bantuan="Hanya tampil untuk peserta terdaftar (dan lunas)." />
            </div>
        </div>

        <div class="space-y-6">
            <div class="panel-kaca space-y-5 p-6">
                <x-pilih nama="status" label="Status" :pilihan="['draf' => 'Draf (tidak tampil)', 'terbit' => 'Terbit']" :nilai="$acara->status" wajib />
                <x-bidang nama="kuota" label="Kuota" tipe="number" min="1" :nilai="$acara->kuota" bantuan="Kosong = tanpa batas." />
                <x-bidang nama="harga" label="Harga (Rp)" tipe="number" min="0" step="1000" :nilai="$acara->harga" wajib bantuan="0 = gratis." />
                <x-bidang nama="batas_bayar_jam" label="Kursi ditahan (jam)" tipe="number" min="1" max="168" :nilai="$acara->batas_bayar_jam" wajib bantuan="Lama menunggu pembayaran sebelum kursi dilepas." />
                <x-bidang nama="batas_refund_at" label="Batas refund" tipe="datetime-local" :nilai="$formatWaktu($acara->batas_refund_at)" bantuan="Kosong = H-3 sebelum mulai." />
                <label class="pilihan"><input type="checkbox" name="sertifikat_aktif" value="1" @checked(old('sertifikat_aktif', $acara->sertifikat_aktif))>Terbitkan sertifikat untuk peserta yang hadir</label>
            </div>
            <div class="panel-kaca p-6" data-gambar-bidang>
                <label class="label" for="f-foto">{{ $acara->foto ? 'Ganti foto / poster' : 'Foto / poster (opsional)' }}</label>
                <img @if ($acara->foto) src="{{ $acara->foto }}" @else hidden @endif data-pratinjau alt="" class="mb-3 max-h-80 w-full rounded-lg bg-black/20 object-contain">
                <input id="f-foto" type="file" name="foto" accept="image/jpeg,image/png,image/webp" class="input" data-kecilkan="2000" aria-describedby="f-foto-bantuan" @error('foto') aria-invalid="true" @enderror>
                <p id="f-foto-bantuan" class="bantuan">JPG/PNG/WebP, maks. {{ \App\Services\PemrosesFoto::maksLabel() }}; foto besar dari HP otomatis diperkecil. Poster tegak (mis. 4:5) tampil utuh, tidak dipotong.</p>
                @if ($errors->any() && ! $errors->has('foto'))
                    <p class="mt-2 text-xs text-amber-200">Ada isian yang perlu diperbaiki. Kalau tadi sudah memilih foto, pilih ulang sebelum menyimpan.</p>
                @endif
                @if ($acara->foto)
                    <label class="mt-3 flex items-center gap-2 text-xs text-white/70"><input type="checkbox" name="hapus_foto" value="1"> Hapus foto / poster</label>
                @endif
                @error('foto')<p class="galat">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="tombol-utama w-full">Simpan acara</button>
        </div>
    </form>

    @if ($acara->exists && ! $acara->batal())
        <div class="mt-10 grid grid-cols-1 gap-6 lg:grid-cols-2">
            <form method="POST" action="{{ route('admin.acara.batal', $acara) }}" class="panel-kaca space-y-4 p-6" data-konfirmasi="Batalkan acara? Semua peserta dikabari dan pembayaran lunas masuk antrean refund.">
                @csrf @method('PATCH')
                <h2 class="text-xl">Batalkan acara</h2>
                <x-bidang nama="alasan" label="Alasan (dikirim ke peserta)" wajib maxlength="300" />
                <button type="submit" class="tombol-bahaya">Batalkan acara</button>
            </form>
            <form method="POST" action="{{ route('admin.acara.destroy', $acara) }}" class="panel-kaca space-y-4 p-6" data-konfirmasi="Hapus acara ini?">
                @csrf @method('DELETE')
                <h2 class="text-xl">Hapus acara</h2>
                <p class="text-sm text-white/70">Hanya untuk acara tanpa pendaftar (misal salah input). Acara yang sudah ada pendaftar harus dibatalkan.</p>
                <button type="submit" class="tombol-bahaya">Hapus</button>
            </form>
        </div>
    @endif
@endsection
