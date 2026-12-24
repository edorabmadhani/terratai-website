@extends('layouts.saya')

@section('title', 'Kuitansi '.$pembayaran->nomor().' | '.$situs->nama_pendek)

@php($acaraK = $pembayaran->pendaftaran->acara)

@section('isi-saya')
    <div class="mx-auto max-w-2xl">
        <div class="cetak-terang panel-kaca p-8 sm:p-10">
            <div class="flex items-start justify-between gap-4">
                <div>
                    <p class="font-judul text-lg font-semibold tracking-wide text-white">{{ $situs->nama_pendek }}</p>
                    <p class="text-xs text-white/70">{{ $situs->nama_komunitas }}</p>
                </div>
                <div class="text-right">
                    <p class="label-mono">Kuitansi</p>
                    <p class="tabular-nums text-sm text-white">{{ $pembayaran->nomor() }}</p>
                </div>
            </div>
            <dl class="mt-10 grid grid-cols-[auto_1fr] gap-x-6 gap-y-3 text-sm">
                <dt class="text-white/70">Diterima dari</dt><dd class="text-white">{{ $pembayaran->user?->nama }}</dd>
                <dt class="text-white/70">Untuk</dt><dd class="text-white">{{ $acaraK->judul }}<br><span class="text-white/70">{{ $acaraK->waktuLabel() }}</span></dd>
                <dt class="text-white/70">Metode</dt><dd class="text-white">{{ $pembayaran->metode === 'manual' ? 'Transfer / QRIS' : $pembayaran->metode }}</dd>
                <dt class="text-white/70">Tanggal bayar</dt><dd class="text-white">{{ $pembayaran->dibayar_at?->translatedFormat('j F Y H.i') }} WIB</dd>
                <dt class="text-white/70">Status</dt><dd class="text-white">{{ $pembayaran->statusLabel() }}</dd>
            </dl>
            <div class="mt-8 flex items-end justify-between border-t border-white/10 pt-6">
                <span class="text-sm text-white/70">Jumlah</span>
                <span class="font-judul text-4xl font-semibold text-white">{{ $pembayaran->totalLabel() }}</span>
            </div>
        </div>
        <div class="tidak-dicetak mt-6 flex justify-center gap-3">
            <button type="button" class="tombol-utama" data-cetak>Cetak / simpan PDF</button>
            <a href="{{ route('saya.dasbor') }}" class="tombol-kecil">Kembali</a>
        </div>
    </div>
@endsection
