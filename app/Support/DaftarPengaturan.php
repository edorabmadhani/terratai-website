<?php

namespace App\Support;

/**
 * Satu-satunya daftar pengaturan situs: dipakai form admin (fase 7), validasi, dan nilai bawaan.
 * Menambah pengaturan = tambah satu entri di sini, lalu pakai `$situs->kunci` di view.
 */
class DaftarPengaturan
{
    private const TENTANG = <<<'TEKS'
        Terratai adalah komunitas belajar AI yang berpusat di Purwokerto, Banyumas. Kami mulai sebagai Komunitas AI Purwokerto. Kini namanya Terratai: pusatnya tetap di Banyumas, anggotanya boleh dari daerah mana saja.

        ## Untuk siapa

        Siapa saja yang ingin memakai AI untuk kerja, usaha, belajar, atau berkarya. Tidak perlu bisa coding, dan keanggotaannya gratis.

        ## Yang kami lakukan

        - Mengadakan meetup, kelas, dan sesi praktik. Temanya diambil dari minat anggota.
        - Memberi tempat bagi anggota untuk menampilkan karya dan tulisannya.
        - Membagikan contoh pemakaian AI untuk UMKM dan sekolah.
        - Membuka kesempatan bagi anggota untuk mendirikan chapter di daerahnya.
        TEKS;

    /** @return array<string, array{judul: string, bidang: array<string, array<string, mixed>>}> */
    public static function kelompok(): array
    {
        return [
            'identitas' => ['judul' => 'Identitas', 'bidang' => [
                'nama_komunitas' => ['label' => 'Nama komunitas', 'tipe' => 'text', 'default' => 'Terratai', 'aturan' => ['string', 'max:60']],
                'nama_pendek' => ['label' => 'Nama di logo', 'tipe' => 'text', 'default' => 'Terratai', 'aturan' => ['string', 'max:24']],
                'tagline' => ['label' => 'Tagline', 'tipe' => 'text', 'default' => 'Belajar AI bareng, dari Banyumas untuk Indonesia.', 'aturan' => ['string', 'max:100']],
            ]],
            'tampilan' => ['judul' => 'Logo & Favicon', 'bidang' => [
                'logo_gambar' => ['label' => 'Logo (PNG/WebP latar transparan, mendatar atau persegi)', 'tipe' => 'gambar', 'default' => '', 'aturan' => [], 'kosong_ok' => true, 'bantuan' => 'Tampil di menu atas dan footer, setinggi 32 px. Kosong = ikon bawaan.'],
                'logo_dengan_teks' => ['label' => 'Tampilkan nama di samping logo', 'tipe' => 'saklar', 'default' => '1', 'aturan' => ['boolean'], 'bantuan' => 'Matikan jika logo sudah berisi tulisan nama komunitas.'],
                'favicon_gambar' => ['label' => 'Favicon / ikon situs (persegi, minimal 512 × 512 px)', 'tipe' => 'gambar', 'default' => '', 'aturan' => [], 'kosong_ok' => true, 'bantuan' => 'Dibuat otomatis ukuran 32, 180 (iPhone), 192 dan 512 px (ikon aplikasi). Kosong = ikon bawaan.'],
            ]],
            'beranda' => ['judul' => 'Teks Beranda', 'bidang' => [
                'hero_judul' => ['label' => 'Judul hero, baris 1', 'tipe' => 'text', 'default' => 'Belajar AI Bareng,', 'aturan' => ['string', 'max:40']],
                'hero_judul_gradien' => ['label' => 'Judul hero, baris 2', 'tipe' => 'text', 'default' => 'dari Banyumas untuk Indonesia', 'aturan' => ['string', 'max:40']],
                'hero_foto' => ['label' => 'Foto hero (kegiatan komunitas, mendatar)', 'tipe' => 'gambar', 'default' => '', 'aturan' => [], 'kosong_ok' => true, 'bantuan' => 'Pakai foto kegiatan sendiri dan pastikan orang di foto setuju ditampilkan. Kosong = lambang Terratai.'],
                'hero_deskripsi' => ['label' => 'Deskripsi hero', 'tipe' => 'textarea', 'default' => 'Komunitas terbuka untuk siapa saja yang ingin memakai AI untuk kerja, usaha, belajar, dan berkarya. Dari yang baru coba ChatGPT sampai yang sudah membuat agent sendiri.', 'aturan' => ['string', 'max:260']],
                'lencana_bawaan' => ['label' => 'Lencana hero saat belum ada acara', 'tipe' => 'text', 'default' => 'Pendaftaran anggota dibuka', 'aturan' => ['string', 'max:40']],
            ]],
            'tentang' => ['judul' => 'Tentang Kami', 'bidang' => [
                'tentang_singkat' => ['label' => 'Ringkasan di footer', 'tipe' => 'textarea', 'default' => 'Terratai adalah komunitas belajar AI yang berpusat di Banyumas dan terbuka untuk siapa saja di Indonesia.', 'aturan' => ['string', 'max:200']],
                'tentang_isi' => ['label' => 'Isi halaman Tentang kami', 'tipe' => 'textarea', 'default' => self::TENTANG, 'aturan' => ['string', 'max:5000'], 'bantuan' => 'Format: ## subjudul, - daftar, **tebal**, [teks](https://tautan).'],
            ]],
            'kanal' => ['judul' => 'Kanal Komunitas', 'bidang' => [
                'wa_grup_url' => ['label' => 'Tautan grup/komunitas WhatsApp (khusus anggota)', 'tipe' => 'url', 'default' => '', 'aturan' => ['url:https', 'max:200', 'regex:#^https://(chat\.whatsapp\.com|whatsapp\.com/channel|wa\.me)/#i'], 'kosong_ok' => true, 'pesan' => 'Harus tautan https://chat.whatsapp.com/…', 'bantuan' => 'Hanya tampil di dasbor anggota yang sudah melengkapi profil, tidak pernah di halaman publik (cegah spam). Jika tautan bocor, buat ulang tautan undangan di WhatsApp lalu ganti di sini.'],
                'instagram_url' => ['label' => 'Instagram', 'tipe' => 'url', 'default' => '', 'aturan' => ['url:https', 'max:200', 'regex:#^https://(www\.)?instagram\.com/#i'], 'kosong_ok' => true, 'pesan' => 'Harus tautan https://instagram.com/…'],
                'discord_url' => ['label' => 'Discord', 'tipe' => 'url', 'default' => '', 'aturan' => ['url:https', 'max:200', 'regex:#^https://(discord\.gg|(www\.)?discord\.com)/#i'], 'kosong_ok' => true, 'pesan' => 'Harus tautan https://discord.gg/…'],
                'youtube_url' => ['label' => 'YouTube', 'tipe' => 'url', 'default' => '', 'aturan' => ['url:https', 'max:200', 'regex:#^https://(www\.)?youtube\.com/#i'], 'kosong_ok' => true, 'pesan' => 'Harus tautan https://youtube.com/…'],
                'tiktok_url' => ['label' => 'TikTok', 'tipe' => 'url', 'default' => '', 'aturan' => ['url:https', 'max:200', 'regex:#^https://(www\.|vm\.)?tiktok\.com/#i'], 'kosong_ok' => true, 'pesan' => 'Harus tautan https://tiktok.com/…'],
                'email_kontak' => ['label' => 'Email pengurus', 'tipe' => 'text', 'default' => '', 'aturan' => ['email:rfc', 'max:120'], 'kosong_ok' => true],
            ]],
            'pembayaran' => ['judul' => 'Pembayaran Acara', 'bidang' => [
                'rekening_bank' => ['label' => 'Nama bank', 'tipe' => 'text', 'default' => '', 'aturan' => ['string', 'max:40'], 'kosong_ok' => true, 'bantuan' => 'Contoh: BCA, BRI, Bank Jateng.'],
                'rekening_nomor' => ['label' => 'Nomor rekening', 'tipe' => 'text', 'default' => '', 'aturan' => ['regex:/^[0-9 \-]{5,30}$/'], 'kosong_ok' => true, 'pesan' => 'Nomor rekening hanya angka, spasi, atau tanda hubung.'],
                'rekening_nama' => ['label' => 'Atas nama', 'tipe' => 'text', 'default' => '', 'aturan' => ['string', 'max:80'], 'kosong_ok' => true],
                'qris_gambar' => ['label' => 'Gambar QRIS statis', 'tipe' => 'gambar', 'default' => '', 'aturan' => [], 'kosong_ok' => true, 'bantuan' => 'Opsional. Anggota memasukkan nominal unik sendiri saat scan.'],
            ]],
            'sertifikat' => ['judul' => 'Sertifikat', 'bidang' => [
                'sertifikat_prefiks' => ['label' => 'Awalan nomor sertifikat', 'tipe' => 'text', 'default' => 'AIPWT', 'aturan' => ['regex:/^[A-Z0-9\-]{2,12}$/'], 'pesan' => 'Huruf kapital, angka, atau tanda hubung (2–12 karakter).', 'bantuan' => 'Nomor jadi: AIPWT/2026/11/0001.'],
                'penandatangan_nama' => ['label' => 'Nama penandatangan', 'tipe' => 'text', 'default' => '', 'aturan' => ['string', 'max:80'], 'kosong_ok' => true],
                'penandatangan_jabatan' => ['label' => 'Jabatan penandatangan', 'tipe' => 'text', 'default' => 'Ketua Komunitas', 'aturan' => ['string', 'max:60']],
                'tanda_tangan_gambar' => ['label' => 'Gambar tanda tangan (PNG latar transparan)', 'tipe' => 'gambar', 'default' => '', 'aturan' => [], 'kosong_ok' => true],
            ]],
            'seo' => ['judul' => 'SEO, GEO & Analytics', 'bidang' => [
                'seo_judul' => ['label' => 'Judul beranda (title)', 'tipe' => 'text', 'default' => 'Terratai — Komunitas Belajar AI Indonesia', 'aturan' => ['string', 'max:70'], 'bantuan' => 'Ideal ≤ 60 karakter.'],
                'seo_deskripsi' => ['label' => 'Deskripsi beranda (meta)', 'tipe' => 'textarea', 'default' => 'Komunitas belajar AI Indonesia yang berpusat di Banyumas. Ikut meetup, kelas online, dan ngoprek bareng. Gratis untuk pemula sampai mahir.', 'aturan' => ['string', 'max:170'], 'bantuan' => 'Ideal 70–160 karakter.'],
                'og_gambar' => ['label' => 'Gambar saat link dibagikan (WhatsApp, Facebook, X)', 'tipe' => 'gambar', 'default' => '', 'aturan' => [], 'kosong_ok' => true, 'bantuan' => 'Dipotong otomatis ke 1200 × 630 px. Halaman acara, blog, dan karya memakai fotonya sendiri jika ada.'],
                'sembunyikan_dari_google' => ['label' => 'Sembunyikan situs dari mesin pencari', 'tipe' => 'saklar', 'default' => '1', 'aturan' => ['boolean'], 'bantuan' => 'Aktif selama uji coba. WAJIB dimatikan saat peluncuran.'],
                'verifikasi_google' => ['label' => 'Kode verifikasi Google Search Console', 'tipe' => 'text', 'default' => '', 'aturan' => ['regex:/^[A-Za-z0-9_\\-]{10,100}$/'], 'kosong_ok' => true, 'pesan' => 'Tempel kode dari tag meta Search Console (boleh tempel seluruh tag).', 'bantuan' => 'Search Console → Tambah properti → Tag HTML. Boleh tempel seluruh tag <meta>, kodenya diambil otomatis.'],
                'verifikasi_bing' => ['label' => 'Kode verifikasi Bing Webmaster', 'tipe' => 'text', 'default' => '', 'aturan' => ['regex:/^[A-Za-z0-9_\\-]{10,100}$/'], 'kosong_ok' => true, 'pesan' => 'Tempel kode dari tag meta Bing (boleh tempel seluruh tag).'],
                'ga4_id' => ['label' => 'ID Google Analytics 4', 'tipe' => 'text', 'default' => '', 'aturan' => ['regex:/^G-[A-Z0-9]{4,20}$/'], 'kosong_ok' => true, 'pesan' => 'Format ID GA4: G-XXXXXXXXXX.', 'bantuan' => 'Kosong = tanpa analytics (tanpa cookie pihak ketiga).'],
                'izinkan_ai_crawler' => ['label' => 'Izinkan mesin AI (ChatGPT, Claude, Gemini, Perplexity) membaca situs', 'tipe' => 'saklar', 'default' => '1', 'aturan' => ['boolean'], 'bantuan' => 'GEO: agar komunitas muncul saat orang bertanya ke asisten AI. Halaman /llms.txt merangkum situs untuk mereka.'],
                'deskripsi_ai' => ['label' => 'Ringkasan untuk mesin AI (llms.txt)', 'tipe' => 'textarea', 'default' => '', 'aturan' => ['string', 'max:1000'], 'kosong_ok' => true, 'bantuan' => 'Kosong = memakai tagline + deskripsi beranda. Tulis fakta: siapa, di mana, kegiatan apa, untuk siapa.'],
                'geo_tempat' => ['label' => 'Lokasi (nama tempat)', 'tipe' => 'text', 'default' => 'Purwokerto, Banyumas, Jawa Tengah', 'aturan' => ['string', 'max:100'], 'bantuan' => 'Dipakai meta geo & data terstruktur (SEO lokal).'],
                'geo_wilayah' => ['label' => 'Kode wilayah ISO 3166-2', 'tipe' => 'text', 'default' => 'ID-JT', 'aturan' => ['regex:/^[A-Z]{2}(-[A-Z0-9]{1,3})?$/'], 'pesan' => 'Contoh: ID-JT (Jawa Tengah).'],
                'geo_koordinat' => ['label' => 'Koordinat (lintang, bujur)', 'tipe' => 'text', 'default' => '-7.4244, 109.2302', 'aturan' => ['regex:/^-?\\d{1,2}(\\.\\d+)?,\\s*-?\\d{1,3}(\\.\\d+)?$/'], 'pesan' => 'Format: -7.4244, 109.2302', 'bantuan' => 'Titik pusat komunitas (bawaan: alun-alun Purwokerto).'],
            ]],
            'pwt_ai' => ['judul' => 'PWT AI', 'bidang' => [
                'pwt_ai_aktif' => ['label' => 'PWT AI (extension) aktif', 'tipe' => 'saklar', 'default' => '1', 'aturan' => ['boolean'], 'bantuan' => 'Matikan untuk menghentikan penerbitan kunci baru. Kunci yang sudah dipakai anggota tetap berlaku; cabut lewat panel Token Manager bila perlu.'],
            ]],
            'statistik' => ['judul' => 'Statistik Beranda', 'bidang' => [
                'ambang_statistik' => ['label' => 'Minimal anggota sebelum angka ditampilkan', 'tipe' => 'angka', 'default' => '20', 'aturan' => ['integer', 'min:0', 'max:10000'], 'bantuan' => 'Di bawah angka ini, beranda menampilkan teks umum, bukan jumlah anggota yang masih sedikit.'],
            ]],
        ];
    }

    /** @return array<string, array<string, mixed>> */
    public static function bidang(): array
    {
        return array_merge(...array_values(array_map(fn ($k) => $k['bidang'], self::kelompok())));
    }

    /** @return array<string, string> kunci => nilai bawaan */
    public static function bawaan(): array
    {
        return array_map(fn ($b) => (string) $b['default'], self::bidang());
    }
}
