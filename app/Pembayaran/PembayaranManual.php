<?php

namespace App\Pembayaran;

use App\Models\Pembayaran;
use App\Support\Situs;

/** Transfer bank / QRIS statis dengan nominal unik. Anggota unggah bukti, admin mencocokkan dengan mutasi. */
class PembayaranManual implements PenyediaPembayaran
{
    public function __construct(private Situs $situs) {}

    public function kode(): string
    {
        return 'manual';
    }

    public function siapkan(Pembayaran $pembayaran): void {}

    public function instruksi(Pembayaran $pembayaran): array
    {
        $rekening = [];
        if ($this->situs->rekening_nomor) {
            $rekening[] = ['bank' => $this->situs->rekening_bank, 'nomor' => $this->situs->rekening_nomor, 'nama' => $this->situs->rekening_nama];
        }

        return ['rekening' => $rekening, 'qris' => $this->situs->qris_gambar ?: null, 'unggah_bukti' => true];
    }
}
