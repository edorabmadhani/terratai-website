@extends('layouts.app')

@section('title', 'Verifikasi Sertifikat | '.$situs->nama_pendek)
@section('deskripsi', 'Hasil pengecekan keaslian sertifikat acara '.$situs->nama_komunitas.'. Halaman ini hanya menampilkan nama, acara, tanggal, dan status.')
@section('robots', 'noindex, nofollow')

@section('isi')
    <section class="relative isolate flex min-h-[80svh] items-center overflow-hidden px-4 pb-20 pt-32">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="panel-kaca mx-auto w-full max-w-lg p-8 sm:p-10">
            @if (! $sertifikat)
                <x-ikon nama="shield" class="size-10 text-red-300" />
                <h1 class="mt-5 text-3xl">Sertifikat tidak ditemukan</h1>
                <p class="mt-3 text-sm text-white/70">Tidak ada sertifikat dengan kode <span class="font-mono text-white">{{ $kode }}</span>. Pastikan kode diketik persis, atau scan ulang kode QR di sertifikat.</p>
            @elseif (! $sertifikat->sah())
                <span class="status status--merah">Dicabut</span>
                <h1 class="mt-5 text-3xl">Sertifikat sudah dicabut</h1>
                <p class="mt-3 text-sm text-white/70">Sertifikat nomor <span class="font-mono text-white">{{ $sertifikat->nomor }}</span> dicabut pada {{ $sertifikat->dicabut_at->translatedFormat('j F Y') }} dan tidak berlaku lagi.</p>
            @else
                <span class="status status--hijau">Sah</span>
                <h1 class="mt-5 text-3xl">Sertifikat asli</h1>
                <dl class="mt-6 grid grid-cols-[auto_1fr] gap-x-6 gap-y-3 text-sm">
                    <dt class="text-white/70">Diberikan kepada</dt><dd class="text-white">{{ $sertifikat->nama_tercetak }}</dd>
                    <dt class="text-white/70">Sebagai</dt><dd class="text-white">{{ $sertifikat->peranLabel() }}</dd>
                    <dt class="text-white/70">Acara</dt><dd class="text-white">{{ $sertifikat->acara->judul }}</dd>
                    <dt class="text-white/70">Tanggal acara</dt><dd class="text-white">{{ $sertifikat->acara->mulai_at->translatedFormat('j F Y') }}</dd>
                    <dt class="text-white/70">Nomor</dt><dd class="font-mono text-white">{{ $sertifikat->nomor }}</dd>
                    <dt class="text-white/70">Diterbitkan</dt><dd class="text-white">{{ $sertifikat->diterbitkan_at->translatedFormat('j F Y') }} oleh {{ $situs->nama_komunitas }}</dd>
                </dl>
            @endif
            <a href="{{ route('sertifikat.cari') }}" class="tombol-kecil mt-8">Cek sertifikat lain</a>
        </div>
    </section>
@endsection
