@extends('layouts.app')

@section('title', 'Tentang Kami | '.$situs->nama_pendek)
@section('deskripsi', $situs->tentang_singkat)

@section('isi')
    <div class="mx-auto max-w-3xl px-4 pb-20 pt-28 sm:px-6">
        <h1 class="judul-bagian">Tentang {{ $situs->nama_pendek }}</h1>
        <div class="isi-teks mt-8">{!! \App\Support\TeksRingan::html($situs->tentang_isi) !!}</div>
        <div class="mt-10 flex flex-wrap gap-3 border-t border-white/15 pt-8">
            @guest<a href="{{ route('gabung') }}" class="tombol-beam">Gabung Gratis</a>@endguest
            <a href="{{ route('pengurus') }}" class="tombol-kedua">Kenali pengurus</a>
            <a href="{{ route('program.index') }}" class="tombol-kedua">Lihat program</a>
        </div>
    </div>
@endsection
