<?php

return [
    // Penyedia pembayaran aktif. Saat ini hanya 'manual' (transfer / QRIS statis + nominal unik).
    'penyedia' => env('PEMBAYARAN_PENYEDIA', 'manual'),

    // Bukti transfer dihapus otomatis setelah sekian bulan sejak tagihan selesai (data rekening = data pribadi).
    'simpan_bukti_bulan' => (int) env('PEMBAYARAN_SIMPAN_BUKTI_BULAN', 12),
];
