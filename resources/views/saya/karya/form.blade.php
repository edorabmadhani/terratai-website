@extends('layouts.saya')

@section('title', ($karya->exists ? 'Ubah karya' : 'Tambah karya').' | '.$situs->nama_pendek)

@section('isi-saya')
    <div class="mx-auto max-w-2xl">
        <h1 class="text-3xl">{{ $karya->exists ? 'Ubah karya' : 'Tambah karya' }}</h1>
        <p class="mt-2 text-sm text-white/70">Karya tampil di etalase setelah disetujui pengurus. Setiap perubahan ditinjau ulang.</p>
        <form method="POST" action="{{ $karya->exists ? route('saya.karya.update', $karya) : route('saya.karya.store') }}" enctype="multipart/form-data" class="panel-kaca mt-8 space-y-5 p-6 sm:p-8">
            @csrf
            @if ($karya->exists) @method('PUT') @endif
            @include('partials.bidang-karya')
            <div class="flex items-center gap-3 pt-2">
                <button type="submit" class="tombol-utama">Kirim untuk ditinjau</button>
                <a href="{{ route('saya.karya.index') }}" class="tombol-kecil">Batal</a>
            </div>
        </form>
    </div>
@endsection
