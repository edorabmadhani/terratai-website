@extends('layouts.admin')

@section('title', $program->exists ? 'Ubah program' : 'Program baru')

@section('isi')
    <div class="flex flex-wrap items-center justify-between gap-4">
        <h1 class="text-3xl">{{ $program->exists ? 'Ubah program' : 'Program baru' }}</h1>
        @if ($program->exists && $program->tampil())
            <a href="{{ $program->url() }}" class="tombol-kecil" target="_blank">Lihat halaman</a>
        @endif
    </div>

    <form method="POST" action="{{ $program->exists ? route('admin.program.update', $program) : route('admin.program.store') }}" class="mt-8 grid grid-cols-1 gap-6 xl:grid-cols-3">
        @csrf
        @if ($program->exists) @method('PUT') @endif
        <div class="panel-kaca space-y-5 p-6 xl:col-span-2">
            <x-bidang nama="nama" label="Nama program" :nilai="$program->nama" wajib maxlength="80" />
            <x-bidang nama="ringkasan" label="Ringkasan" tipe="textarea" rows="2" :nilai="$program->ringkasan" wajib maxlength="200" bantuan="30–200 karakter. Tampil di beranda dan Google." />
            <x-bidang nama="untuk_siapa" label="Untuk siapa" :nilai="$program->untuk_siapa" wajib maxlength="120" />
            <x-bidang nama="bentuk" label="Bentuk kegiatan" :nilai="$program->bentuk" wajib maxlength="120" />
            <x-bidang nama="hasil" label="Yang didapat peserta" :nilai="$program->hasil" wajib maxlength="120" />
            <x-bidang nama="deskripsi" label="Penjelasan lengkap" tipe="textarea" rows="10" :nilai="$program->deskripsi" maxlength="10000" bantuan="Format: ## subjudul, - daftar, **tebal**, [teks](https://tautan)." />
        </div>
        <div class="space-y-6">
            <div class="panel-kaca space-y-5 p-6">
                <x-pilih nama="status" label="Status" :pilihan="\App\Models\Program::STATUS" :nilai="$program->status" wajib bantuan="Pilih Berjalan hanya bila kegiatannya memang sudah ada." />
                <x-pilih nama="ajakan" label="Tombol ajakan" :pilihan="\App\Models\Program::AJAKAN" :nilai="$program->ajakan" wajib />
                <x-pilih nama="ikon" label="Ikon" :pilihan="\App\Models\Program::IKON" :nilai="$program->ikon" wajib />
                <x-bidang nama="urutan" label="Urutan tampil" tipe="number" min="0" max="999" :nilai="$program->urutan" wajib bantuan="Angka kecil tampil lebih dulu." />
            </div>
            <button type="submit" class="tombol-utama w-full">Simpan program</button>
        </div>
    </form>

    @if ($program->exists)
        <form method="POST" action="{{ route('admin.program.destroy', $program) }}" class="panel-kaca mt-10 space-y-4 p-6" data-konfirmasi="Hapus program {{ $program->nama }}? Acaranya tetap ada.">
            @csrf @method('DELETE')
            <h2 class="text-xl">Hapus program</h2>
            <p class="text-sm text-white/70">Acara di dalamnya tidak ikut terhapus. Untuk menyembunyikan sementara, ubah statusnya menjadi Draf.</p>
            <button type="submit" class="tombol-bahaya">Hapus</button>
        </form>
    @endif
@endsection
