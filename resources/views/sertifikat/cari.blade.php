@extends('layouts.app')

@section('title', 'Verifikasi Sertifikat | '.$situs->nama_pendek)
@section('deskripsi', 'Cek keaslian sertifikat acara '.$situs->nama_komunitas.'. Masukkan kode verifikasi yang tercetak di sertifikat atau scan kode QR-nya.')

@section('isi')
    <section class="relative isolate flex min-h-[80svh] items-center overflow-hidden px-4 pb-20 pt-32">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="panel-kaca mx-auto w-full max-w-md p-8 text-center sm:p-10">
            <x-ikon nama="badge-check" class="mx-auto size-10 text-merek" />
            <h1 class="mt-5 text-3xl">Verifikasi sertifikat</h1>
            <p class="mt-3 text-sm text-white/70">Masukkan kode verifikasi (12 karakter) yang tercetak di bawah kode QR sertifikat.</p>
            <form method="GET" action="{{ route('sertifikat.cari') }}" class="mt-6 space-y-3 text-left">
                <label for="kode" class="label">Kode verifikasi</label>
                <input id="kode" name="kode" class="input text-center font-mono uppercase tracking-widest" maxlength="16" required autocomplete="off" placeholder="ABCD1234EFGH">
                <button type="submit" class="tombol-utama w-full">Cek keaslian</button>
            </form>
        </div>
    </section>
@endsection
