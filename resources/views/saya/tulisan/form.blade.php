@extends('layouts.saya')

@section('title', ($artikel->exists ? 'Ubah tulisan' : 'Tulis').' | '.$situs->nama_pendek)

@section('isi-saya')
    <div class="mx-auto max-w-3xl">
        <h1 class="text-3xl">{{ $artikel->exists ? 'Ubah tulisan' : 'Tulisan baru' }}</h1>
        <p class="mt-2 text-sm text-white/70">Simpan sebagai draf dulu, atau kirim ke pengurus untuk ditinjau. Tulisan terbit setelah disetujui.</p>
        <form method="POST" action="{{ $artikel->exists ? route('saya.tulisan.update', $artikel) : route('saya.tulisan.store') }}" enctype="multipart/form-data" class="panel-kaca mt-8 space-y-5 p-6 sm:p-8">
            @csrf
            @if ($artikel->exists) @method('PUT') @endif
            @include('blog.bidang-form', ['artikel' => $artikel])
            <div class="flex flex-wrap items-center gap-3 pt-2">
                <button type="submit" name="aksi" value="kirim" class="tombol-utama">Kirim untuk ditinjau</button>
                <button type="submit" name="aksi" value="draf" class="tombol-kecil">Simpan draf</button>
                <button type="submit" formaction="{{ route('saya.tulisan.pratinjau-form', $artikel->exists ? ['dari' => $artikel->id] : []) }}" formtarget="_blank" formnovalidate class="tombol-kecil"><x-ikon nama="eye" class="size-4" />Pratinjau</button>
                <a href="{{ route('saya.tulisan.index') }}" class="tombol-kecil">Batal</a>
            </div>
        </form>
    </div>
@endsection
