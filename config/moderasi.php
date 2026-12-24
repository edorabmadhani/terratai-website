<?php

/*
 * Moderasi otomatis karya & tulisan anggota (docs/RANCANGAN-MODERASI-AI.md).
 * Mode (mati/saran/otomatis) dan kunci API disimpan di tabel pengaturan lewat /admin/moderasi-ai, bukan di sini.
 */
return [
    // Satu-satunya akun yang boleh memasang/mengganti kunci API (email Google). Kosong = tidak ada yang boleh.
    'pemilik_kunci' => env('MODERASI_PEMILIK_KUNCI'),

    'model' => env('MODERASI_MODEL', 'claude-haiku-5-5'),
    'batas_harian' => (int) env('MODERASI_BATAS_HARIAN', 200),
    'yakin_minimal' => 0.85,

    // Penelusur tautan
    'maks_tautan' => 10,
    'maks_lompatan' => 6,
    'detik_per_lompatan' => 8,
    'maks_byte' => 512 * 1024,

    // Selalu ditinjau pengurus (keputusan pemilik 23 Nov 2026): toko, marketplace, afiliasi, dan kontak langsung.
    'domain_jualan' => [
        'shopee.co.id', 'shopee.com', 'shp.ee', 'tokopedia.com', 'tokopedia.link', 'tk.tokopedia.com', 'lazada.co.id', 's.lazada.co.id',
        'blibli.com', 'bukalapak.com', 'shop.tiktok.com', 'vt.tokopedia.com', 'amazon.com', 'amzn.to', 'aliexpress.com',
        'gumroad.com', 'lynk.id', 'mayar.id', 'myr.id', 'trakteer.id', 'saweria.co', 'karyakarsa.com', 'linktr.ee',
        'wa.me', 'api.whatsapp.com', 'chat.whatsapp.com', 't.me', 'telegram.me',
    ],

    // Langsung ditolak bila muncul di rantai tautan (selain hasil Google Safe Browsing)
    'domain_terlarang' => [],
];
