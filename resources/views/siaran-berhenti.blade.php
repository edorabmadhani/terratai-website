@extends('layouts.app')

@section('title', 'Berhenti menerima siaran | '.$situs->nama_pendek)
@section('robots', 'noindex, nofollow')

@section('isi')
    <section class="mx-auto max-w-xl px-4 pb-24 pt-32 sm:pt-40">
        <div class="panel-kaca p-6 sm:p-8">
            <p class="label-mono">Email siaran</p>
            @if ($sudah)
                <h1 class="mt-3 text-2xl">Kamu tidak lagi menerima siaran</h1>
                <p class="mt-3 text-sm text-white/70">Email ke semua anggota tidak dikirim lagi ke akun {{ $user->nama }}. Email penting tetap dikirim: tagihan, pendaftaran dan pengingat acara, sertifikat, serta email yang ditujukan langsung kepadamu.</p>
                <p class="mt-3 text-sm text-white/70">Berubah pikiran? Nyalakan lagi di <a href="{{ route('saya.profil') }}" class="tautan">Profil &amp; privasi</a>.</p>
            @else
                <h1 class="mt-3 text-2xl">Berhenti menerima siaran?</h1>
                <p class="mt-3 text-sm text-white/70">Akun {{ $user->nama }} tidak akan lagi menerima email yang dikirim pengurus ke semua anggota. Email tagihan, acara yang kamu ikuti, dan sertifikat tetap dikirim.</p>
                <form method="POST" action="{{ $aksi }}" class="mt-6">
                    <button type="submit" class="tombol-utama">Ya, berhenti menerima siaran</button>
                </form>
            @endif
        </div>
    </section>
@endsection
