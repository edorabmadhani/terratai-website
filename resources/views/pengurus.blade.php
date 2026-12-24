@extends('layouts.app')

@section('title', 'Pengurus | '.$situs->nama_pendek)
@section('deskripsi', 'Struktur kepengurusan '.$situs->nama_komunitas.': ketua, sekretaris, bendahara, dan koordinator divisi beserta kontaknya.')
@section('canonical', route('pengurus'))

@section('isi')
    <section class="relative isolate overflow-hidden pb-24 pt-32 sm:pt-40">
        <div class="hero-pendar -z-10" aria-hidden="true"></div>
        <div class="mx-auto max-w-5xl px-4 sm:px-6">
            <p class="label-mono">Kepengurusan{{ $periode ? ' '.$periode->nama : '' }}</p>
            <h1 class="judul-bagian mt-3">Pengurus komunitas</h1>
            <p class="mt-5 max-w-2xl leading-relaxed text-white/70">Pengurus adalah anggota yang menjalankan kegiatan {{ $situs->nama_komunitas }}. Ada pertanyaan soal acara, kemitraan, atau keanggotaan? Hubungi pengurus sesuai bidangnya.</p>

            @if ($inti->isEmpty() && $divisi->isEmpty())
                <div class="panel-kaca mt-12 p-8 text-center text-white/70">Struktur kepengurusan sedang disusun. Pantau lagi halaman ini, ya.</div>
            @else
                @if ($inti->isNotEmpty())
                    <h2 class="mt-14 text-2xl">Pengurus inti</h2>
                    <ul class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($inti as $pengurusItem)
                            @include('partials.kartu-pengurus')
                        @endforeach
                    </ul>
                @endif

                @foreach ($divisi as $kodeDivisi => $anggotaDivisi)
                    <h2 class="mt-14 text-2xl">Divisi {{ \App\Models\JabatanPengurus::DIVISI[$kodeDivisi] }}</h2>
                    <ul class="mt-6 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        @foreach ($anggotaDivisi as $pengurusItem)
                            @include('partials.kartu-pengurus')
                        @endforeach
                    </ul>
                @endforeach
            @endif

            <div class="panel-kaca mt-14 flex flex-col gap-4 p-6 sm:flex-row sm:items-center sm:justify-between">
                <p class="text-white/70">Ingin ikut mengurus komunitas? Gabung sebagai anggota dan pilih "bersedia jadi pengurus" di profilmu. Pengurus akan mengundang langsung lewat situs.</p>
                <a href="{{ route('gabung') }}" class="tombol-kedua shrink-0">Gabung</a>
            </div>

            @if ($riwayat->isNotEmpty())
                <h2 class="mt-16 text-2xl">Pengurus periode sebelumnya</h2>
                @foreach ($riwayat as $riwayatPeriode)
                    <section class="mt-6" aria-label="Periode {{ $riwayatPeriode['periode']->nama }}">
                        <h3 class="label-mono">Periode {{ $riwayatPeriode['periode']->nama }}</h3>
                        <ul class="mt-3 grid grid-cols-1 gap-x-6 gap-y-2 text-sm sm:grid-cols-2">
                            @foreach ($riwayatPeriode['jabatan'] as $jabatanLalu)
                                <li class="text-white/70"><span class="text-white">{{ $jabatanLalu->user->nama }}</span> · {{ $jabatanLalu->label() }}</li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            @endif
        </div>
    </section>
@endsection
