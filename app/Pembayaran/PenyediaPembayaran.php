<?php

namespace App\Pembayaran;

use App\Models\Pembayaran;

/**
 * Cara anggota membayar tagihan. Saat ini hanya manual (transfer/QRIS statis + nominal unik).
 * Gateway (Midtrans, Xendit, Tripay, iPayku) = kelas baru yang memenuhi antarmuka ini + rute webhook
 * yang memverifikasi tanda tangan, lalu memanggil LayananPembayaran::tandaiLunas(). Alur pendaftaran tidak berubah.
 */
interface PenyediaPembayaran
{
    /** Kode metode yang disimpan di pembayaran.metode. */
    public function kode(): string;

    /** Dipanggil setelah tagihan dibuat (gateway: buat transaksi di pihak penyedia). */
    public function siapkan(Pembayaran $pembayaran): void;

    /**
     * Data instruksi bayar untuk halaman tagihan.
     *
     * @return array{rekening: list<array{bank: string, nomor: string, nama: string}>, qris: ?string, unggah_bukti: bool}
     */
    public function instruksi(Pembayaran $pembayaran): array;
}
