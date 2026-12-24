<?php

namespace App\Support;

/**
 * Isi halaman Panduan pengurus (/admin/panduan) dan ringkasan tugas di halaman undangan jabatan.
 * TUGAS = peran organisasi per jabatan (bebas diubah pengurus). CARA = langkah di panel per hak
 * (ikuti JabatanPengurus::HAK & menu Navigasi::admin; ubah di sini bila alur panel berubah).
 */
class PanduanPengurus
{
    /** @var array<string, list<string>> */
    public const TUGAS = [
        'ketua' => [
            'Menentukan arah dan program komunitas bersama pengurus, memimpin rapat pengurus.',
            'Mengisi kursi pengurus: mengundang, mengganti, dan mencopot pengurus di menu Kepengurusan.',
            'Menyetujui acara besar dan kerja sama penting, menjadi wajah komunitas di depan mitra.',
            'Menjaga suasana komunitas: menegur dan, bila perlu, memblokir anggota yang melanggar aturan.',
        ],
        'sekretaris' => [
            'Mengurus administrasi: notulen rapat, surat, dan arsip kegiatan.',
            'Merawat data anggota dan membantu Ketua mengisi kursi pengurus (selain Ketua).',
            'Menyiapkan voting komunitas dan mengumumkan hasilnya.',
            'Mengunduh data anggota hanya untuk keperluan komunitas, lalu menghapus salinannya.',
        ],
        'bendahara' => [
            'Memeriksa bukti transfer acara berbayar dan menandai lunas atau menolak dengan alasan.',
            'Memproses permintaan refund dan menandainya setelah uang dikembalikan.',
            'Menyusun laporan keuangan tiap acara dari ekspor CSV pembayaran.',
        ],
        'akademi' => [
            'Menyusun kurikulum kelas dan alur belajar anggota dari pemula sampai mahir.',
            'Merancang kelas per level dari menu Peta minat: siapa saja peminatnya, jadwal yang cocok, dan calon pemateri.',
            'Membuat acara kelas/workshop, mencatat kehadiran, dan menerbitkan sertifikat.',
            'Menjaga mutu materi di blog dan karya anggota yang bersifat edukasi.',
        ],
        'build-tech' => [
            'Memandu proyek dan sesi ngoprek anggota.',
            'Memoderasi karya dan tulisan teknis (setujui, atau tolak dengan catatan perbaikan).',
            'Membantu admin bila ada kendala teknis situs.',
        ],
        'kemitraan' => [
            'Menanggapi pengajuan kemitraan dari kampus, sekolah, UMKM, instansi, dan perusahaan (usahakan ≤ 3 hari kerja).',
            'Mencari sponsor dan penyedia tempat untuk acara komunitas.',
            'Mencatat status tiap pengajuan di menu Kemitraan agar pengurus lain tahu perkembangannya.',
        ],
        'event' => [
            'Merencanakan dan membuat acara: meetup, kelas online, workshop.',
            'Mengelola peserta: presensi saat acara, mengeluarkan peserta bila perlu.',
            'Mengunggah foto kegiatan dan menerbitkan sertifikat setelah acara selesai.',
        ],
        'media' => [
            'Mengelola publikasi: tulisan blog, karya anggota, dan media sosial komunitas.',
            'Memoderasi tulisan, karya, dan komentar sebelum tampil publik.',
        ],
        'member-care' => [
            'Menyapa dan membantu anggota baru, menjawab pertanyaan anggota.',
            'Menghubungi anggota lewat kontak di profil mereka bila perlu (bukan untuk promosi pribadi).',
            'Memoderasi komentar dan menjaga diskusi tetap sopan.',
        ],
    ];

    /** Langkah kerja di panel per hak. @var array<string, array{judul: string, rute: ?string, langkah: list<string>}> */
    public const CARA = [
        'kelola-acara' => ['judul' => 'Acara & peserta', 'rute' => 'admin.acara.index', 'langkah' => [
            'Buka menu Acara & peserta, klik Buat acara. Isi judul, waktu, tempat/tautan, kuota, dan harga (0 = gratis).',
            'Saat acara berlangsung, buka Peserta lalu tandai hadir tiap peserta. Kehadiran menentukan siapa yang dapat sertifikat.',
            'Kabari peserta lewat tombol Email peserta di halaman Peserta (terdaftar, termasuk daftar tunggu, atau yang hadir saja).',
            'Unggah dokumentasi lewat Foto kegiatan. Acara batal: tombol Batal dengan alasan; peserta dikabari email dan yang sudah bayar masuk antrean refund.',
        ]],
        'kelola-sertifikat' => ['judul' => 'Sertifikat', 'rute' => 'admin.acara.index', 'langkah' => [
            'Setelah acara selesai, buka Peserta acara itu, klik Terbitkan sertifikat. Penerima = peserta hadir + pemateri, dikabari email.',
            'Peserta yang ditandai hadir belakangan: klik Terbitkan susulan.',
            'Salah terbit: klik Cabut dengan alasan. Halaman verifikasi akan menampilkan status dicabut.',
        ]],
        'kelola-pembayaran' => ['judul' => 'Pembayaran', 'rute' => 'admin.pembayaran.index', 'langkah' => [
            'Buka menu Pembayaran. Cocokkan bukti transfer dengan nominal (termasuk kode unik) di mutasi rekening/QRIS.',
            'Cocok: Tandai lunas. Tidak cocok: Tolak dengan alasan yang jelas agar anggota bisa mengunggah ulang.',
            'Tab Antrean refund: kembalikan uang, lalu klik Tandai dikembalikan.',
            'Ekspor CSV untuk laporan keuangan per acara.',
        ]],
        'kelola-konten' => ['judul' => 'Moderasi karya & blog', 'rute' => 'admin.karya.index', 'langkah' => [
            'Menu Moderasi karya dan Blog menampilkan kiriman yang menunggu. Moderasi AI memberi catatan awal, keputusan tetap di pengurus.',
            'Setujui bila layak tampil. Tolak dengan catatan perbaikan yang sopan dan spesifik.',
            'Komentar yang melanggar bisa dihapus dari halaman tulisan/karyanya.',
        ]],
        'kelola-kemitraan' => ['judul' => 'Kemitraan', 'rute' => 'admin.kemitraan.index', 'langkah' => [
            'Pengajuan baru masuk ke menu Kemitraan dan email pengurus kemitraan.',
            'Hubungi pengaju lewat email/WA yang dia isi, lalu ubah status pengajuan sesuai perkembangan.',
        ]],
        'kelola-voting' => ['judul' => 'Voting', 'rute' => 'admin.voting.index', 'langkah' => [
            'Buat voting dengan pertanyaan, pilihan, dan batas waktu.',
            'Voting gambar: unggah gambar di tiap pilihan (misalnya desain logo); anggota memilih dari kartu gambar. Gambar sampul opsional.',
            'Setelah ada yang memilih, pilihan dan gambarnya terkunci agar hasil tetap sah.',
            'Tutup voting saat selesai, lalu umumkan hasilnya.',
        ]],
        'kelola-lomba' => ['judul' => 'Lomba', 'rute' => 'admin.lomba.index', 'langkah' => [
            'Menu Lomba menampilkan semua kiriman beserta nama peserta, status lengkap, dan rekap nilai juri. Jangan bocorkan nama pembuat karya ke juri.',
            'Daftarkan email juri (akun Google). Juri menilai di halaman juri setelah pengumpulan ditutup.',
            'Setelah semua juri menilai, kunci kurasi, centang finalis, lalu klik Buat voting dari finalis. Atur jadwal dan terbitkan votingnya di menu Voting.',
            'Setelah voting selesai, tetapkan Juara 1–3 lalu klik Umumkan.',
        ]],
        'lihat-data-pribadi' => ['judul' => 'Data anggota', 'rute' => 'admin.anggota.index', 'langkah' => [
            'Menu Anggota menampilkan kontak (email, WhatsApp). Pakai hanya untuk urusan komunitas.',
            'Jangan menyalin kontak anggota ke grup lain, menyebarkannya, atau memakainya untuk promosi pribadi.',
        ]],
        'ekspor-data' => ['judul' => 'Ekspor data (CSV)', 'rute' => null, 'langkah' => [
            'Tombol Ekspor CSV ada di halaman yang kamu kelola. Setiap ekspor tercatat di log audit.',
            'Simpan berkas di tempat aman dan hapus setelah selesai dipakai.',
        ]],
        'kelola-anggota' => ['judul' => 'Kelola anggota', 'rute' => 'admin.anggota.index', 'langkah' => [
            'Buka profil anggota di menu Anggota. Ketua bisa memblokir anggota biasa yang melanggar; anggota terblokir tidak bisa masuk.',
            'Peran pengurus mengikuti jabatan: angkat/copot lewat menu Kepengurusan, bukan lewat ubah peran.',
        ]],
        'kelola-kepengurusan' => ['judul' => 'Kepengurusan', 'rute' => 'admin.kepengurusan.index', 'langkah' => [
            'Di kartu jabatan, klik Undang, cari nama anggota (profil lengkap, 18 tahun ke atas), lalu Undang.',
            'Anggota menerima/menolak dari dasbornya dalam 7 hari. Hak panelnya aktif setelah menerima.',
            'Copot dengan alasan bila pengurus tidak aktif lagi; hak panel dan token API-nya langsung dicabut.',
        ]],
        'kirim-email' => ['judul' => 'Kirim email', 'rute' => 'admin.email.index', 'langkah' => [
            'Buka Kirim email. Pilih sasaran: satu anggota (dari halaman Anggota → Kirim email) atau semua anggota aktif.',
            'Selalu kirim uji ke dirimu dulu untuk mengecek tampilan, baru kirim ke sasaran sebenarnya. Email tidak bisa ditarik.',
            'Tautan hanya boleh ke situs ini atau WhatsApp (grup/saluran resmi). Siaran ke semua anggota maks. 2 kali per 24 jam; anggota yang berhenti berlangganan dilewati.',
        ]],
        'kelola-pengaturan' => ['judul' => 'Pengaturan situs', 'rute' => 'admin.pengaturan', 'langkah' => [
            'Ubah teks beranda, kontak, rekening/QRIS, tautan grup, dan mode moderasi AI. Perubahan langsung tampil di situs.',
        ]],
    ];

    /** @var list<string> */
    public const ATURAN = [
        'Semua tindakan di panel tercatat di log audit atas namamu.',
        'Data pribadi anggota (email, WhatsApp, usia) hanya untuk urusan komunitas dan tidak boleh disebarkan.',
        'Menolak, mencabut, atau mencopot selalu disertai alasan yang jelas dan sopan.',
        'Hak panel hanya berlaku selama periode kepengurusan berjalan. Kalau mundur atau periode selesai, hak langsung hilang.',
        'Token API & MCP dipakai untuk asisten AI (mis. Claude). Jangan membagikan token; cabut bila tidak dipakai.',
        'Ragu dengan suatu tindakan? Tanyakan dulu ke Ketua atau admin sebelum mengeksekusi.',
    ];

    /** @return list<string> */
    public static function tugas(string $jabatan): array
    {
        return self::TUGAS[$jabatan] ?? [];
    }
}
