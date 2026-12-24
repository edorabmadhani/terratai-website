@extends('layouts.saya')

@section('title', 'Tagihan '.$pembayaran->nomor().' | '.$situs->nama_pendek)

@php($acaraT = $pembayaran->pendaftaran->acara)

@section('isi-saya')
    <div class="mx-auto max-w-2xl">
        <p class="label-mono">Tagihan {{ $pembayaran->nomor() }}</p>
        <h1 class="mt-3 text-3xl sm:text-4xl">{{ $acaraT->judul }}</h1>
        <p class="mt-2 text-sm text-white/70">{{ $acaraT->waktuLabel() }}</p>

        <div class="panel-kaca mt-8 p-6 sm:p-8">
            <div class="flex items-center justify-between gap-3">
                <span @class(['status', 'status--kuning' => $pembayaran->status === 'menunggu', 'status--hijau' => $pembayaran->status === 'lunas', 'status--merah' => in_array($pembayaran->status, ['kedaluwarsa', 'ditolak'], true)])>{{ $pembayaran->statusLabel() }}</span>
                @if ($pembayaran->status === 'menunggu')
                    <span class="tabular-nums text-xs text-white/70">Batas: {{ $pembayaran->batas_bayar_at->translatedFormat('l, j F Y H.i') }} WIB</span>
                @endif
            </div>

            <p class="mt-6 text-sm text-white/70">Total yang harus ditransfer</p>
            <p class="mt-1 font-judul text-5xl font-semibold text-white">{{ $pembayaran->totalLabel() }}</p>
            <p class="mt-2 text-sm text-white/70">Harga {{ \App\Support\Rupiah::format($pembayaran->harga) }} + kode unik <strong class="text-merek">{{ $pembayaran->kode_unik }}</strong>. Transfer <strong>persis</strong> sampai 3 digit terakhir agar pembayaranmu bisa dikenali.</p>

            @if ($pembayaran->status === 'menunggu')
                @if ($instruksi['rekening'] === [] && ! $instruksi['qris'])
                    <div class="pesan pesan--galat mt-6"><p>Rekening tujuan belum diatur pengurus. Hubungi pengurus sebelum membayar.</p></div>
                @endif
                @foreach ($instruksi['rekening'] as $rek)
                    <div class="mt-6 rounded-xl border border-white/10 bg-white/[0.03] p-5">
                        <p class="label-mono">Transfer bank</p>
                        <p class="mt-3 text-white">{{ $rek['bank'] }}</p>
                        <p class="tabular-nums text-2xl text-white">{{ $rek['nomor'] }}</p>
                        <p class="text-sm text-white/70">a.n. {{ $rek['nama'] }}</p>
                        <button type="button" class="salin-tombol tombol-kecil mt-3" data-salin="{{ preg_replace('/\D/', '', $rek['nomor']) }}"><x-ikon nama="copy" class="size-4" /><span data-salin-label>Salin</span></button>
                    </div>
                @endforeach
                @if ($instruksi['qris'])
                    <div class="mt-6 rounded-xl border border-white/10 bg-putih p-5 text-center">
                        <p class="text-sm text-slate-700">Scan QRIS, lalu ketik nominal <strong class="text-slate-900">{{ $pembayaran->totalLabel() }}</strong></p>
                        <img src="{{ $instruksi['qris'] }}" alt="QRIS pembayaran komunitas" width="320" height="320" class="mx-auto mt-3 h-auto w-64">
                    </div>
                @endif

                @if ($instruksi['unggah_bukti'])
                    <div class="mt-8 border-t border-white/10 pt-6">
                        <h2 class="text-xl">Kirim bukti transfer</h2>
                        @if ($pembayaran->bukti_berkas)
                            <p class="pesan pesan--info mt-3">Bukti diterima {{ $pembayaran->bukti_diunggah_at->diffForHumans() }} dan sedang dicek admin. Unggah lagi hanya jika salah berkas.</p>
                        @elseif ($pembayaran->catatan)
                            <p class="pesan pesan--galat mt-3">Bukti sebelumnya ditolak: {{ $pembayaran->catatan }}</p>
                        @endif
                        <form method="POST" action="{{ route('saya.tagihan.bukti', $pembayaran) }}" enctype="multipart/form-data" class="mt-4 space-y-4">
                            @csrf
                            <x-bidang nama="bukti" label="Foto atau screenshot bukti transfer" tipe="file" accept="image/jpeg,image/png,image/webp" wajib :bantuan="'JPG/PNG/WebP, maks. '.\App\Services\PemrosesFoto::maksLabel().'. Disimpan privat, hanya admin yang bisa melihat.'" />
                            <button type="submit" class="tombol-utama">Kirim bukti</button>
                        </form>
                    </div>
                @endif
            @elseif (in_array($pembayaran->status, ['lunas', 'minta_refund', 'dikembalikan'], true))
                <a href="{{ route('saya.tagihan.kuitansi', $pembayaran) }}" class="tombol-utama mt-6">Lihat kuitansi</a>
            @endif
        </div>
        <p class="mt-6 text-center text-xs text-white/70">Jika kursi tidak dibayar sampai batas waktu, kursi dilepas untuk daftar tunggu.</p>
    </div>
@endsection
