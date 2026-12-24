<?php

namespace App\Support;

/** Isi halaman Use Case: contoh pemakaian AI per bidang. Contoh umum, bukan klaim hasil dari klien tertentu. */
class UseCase
{
    public const JENIS = ['umkm', 'sekolah'];

    /** @return list<array{label: string, url: string, ket: string}> */
    public static function menu(): array
    {
        return array_map(fn (string $jenis) => [
            'label' => self::ambil($jenis)['menu'],
            'url' => route('use-case', $jenis),
            'ket' => self::ambil($jenis)['ket_menu'],
        ], self::JENIS);
    }

    /** @return array<string, mixed> */
    public static function ambil(string $jenis): array
    {
        return self::semua()[$jenis];
    }

    /** @return array<string, array<string, mixed>> */
    private static function semua(): array
    {
        return [
            'umkm' => [
                'menu' => 'AI for UMKM',
                'ket_menu' => 'Jualan, promosi, dan catatan usaha',
                'judul' => 'AI untuk UMKM',
                'pembuka' => 'Lima pekerjaan harian usaha kecil yang bisa dibantu AI. Tiap contoh punya prompt siap salin; ganti bagian dalam kurung siku dengan data usahamu.',
                'deskripsi' => 'Contoh pemakaian AI untuk UMKM: balas chat pelanggan, konten promosi, deskripsi produk, hitung modal, dan tanggapi ulasan. Prompt siap salin.',
                'kategori' => 'bisnis-umkm',
                'contoh' => [
                    ['Balas chat pelanggan', 'Pertanyaan yang sama masuk berulang: harga, stok, ongkir, jam buka. Minta AI menyusun jawaban siap pakai, lalu simpan sebagai balasan cepat di WhatsApp Business.', "Saya menjual [produk] di [kota]. Ini daftar harga, jam buka, dan aturan pengiriman saya:\n[tempel datanya]\n\nBuat 10 balasan WhatsApp untuk pertanyaan yang paling sering muncul. Bahasanya ramah dan singkat. Kalau jawabannya tidak ada di data saya, tulis \"perlu dicek\"."],
                    ['Rencana konten sebulan', 'Bingung mau unggah apa setiap hari. AI menyusun jadwal dan draf teksnya, kamu tinggal memotret dan menyesuaikan gaya bicara tokomu.', "Buat jadwal konten Instagram 4 minggu untuk [usaha], 3 unggahan per minggu.\nPembeli saya: [siapa mereka].\nBulan ini ada: [promo atau hari penting].\n\nUntuk tiap unggahan tulis: ide foto yang bisa diambil pakai HP, teks maksimal 60 kata, dan ajakan yang jelas."],
                    ['Deskripsi produk', 'Foto sudah bagus, tapi keterangannya cuma satu baris. AI membantu menulis deskripsi yang menjawab pertanyaan pembeli sebelum mereka bertanya.', "Tulis deskripsi produk untuk marketplace.\nProduk: [nama]\nBahan, ukuran, berat: [isi]\nCara pakai atau simpan: [isi]\n\nPakai fakta di atas saja, jangan menambah klaim. Susun jadi paragraf pembuka 2 kalimat, daftar spesifikasi, dan 3 tanya jawab."],
                    ['Hitung modal dan harga jual', 'Banyak usaha rumahan menebak harga jual. AI bisa merapikan biaya menjadi tabel dan menunjukkan langkah hitungnya. Periksa lagi angkanya dengan kalkulator.', "Bantu saya menghitung modal per porsi [produk].\nBahan dan harga belinya: [daftar]\nGas, listrik, kemasan per hari: [angka]\nJumlah porsi per hari: [angka]\n\nTampilkan dalam tabel beserta langkah hitungnya, lalu beri harga jual untuk untung 30%, 40%, dan 50% dari modal."],
                    ['Tanggapi ulasan', 'Ulasan buruk mudah dibalas dengan emosi. Minta AI menyiapkan draf yang tenang, lalu kamu putuskan apa yang benar-benar bisa ditawarkan.', "Ini ulasan pelanggan saya:\n[tempel ulasan]\n\nYang sebenarnya terjadi: [jelaskan]\nYang bisa saya tawarkan: [penggantian, potongan, atau tidak ada]\n\nTulis balasan maksimal 4 kalimat: akui masalahnya, jelaskan singkat, sampaikan tawarannya. Jangan menyalahkan pelanggan."],
                ],
                'jaga' => [
                    ['Data pelanggan', 'Hapus nama, nomor, dan alamat pelanggan sebelum menempelkan chat ke AI.'],
                    ['Harga dan stok', 'AI bisa salah menyebut angka. Cocokkan dengan catatanmu sebelum dikirim.'],
                    ['Foto produk', 'Jangan memakai gambar buatan AI yang membuat barang tampak berbeda dari aslinya.'],
                ],
                'ajakan' => ['Mau belajar bareng untuk usahamu?', 'Ikut meetup, atau ajak Terratai mengadakan sesi untuk kelompok UMKM di daerahmu.'],
            ],
            'sekolah' => [
                'menu' => 'AI for School',
                'ket_menu' => 'Guru, siswa, dan tata usaha',
                'judul' => 'AI untuk sekolah',
                'pembuka' => 'Lima cara guru, siswa, dan tata usaha memakai AI dengan tetap berpikir sendiri. Tiap contoh punya prompt siap salin; ganti bagian dalam kurung siku.',
                'deskripsi' => 'Contoh pemakaian AI di sekolah: rencana ajar, soal bertingkat, umpan balik tulisan, teman belajar siswa, dan surat sekolah. Prompt siap salin.',
                'kategori' => 'pendidikan',
                'contoh' => [
                    ['Rencana ajar', 'Guru sudah tahu tujuan belajarnya, tetapi butuh ide kegiatan yang cocok dengan kelasnya. AI memberi draf, guru yang memilih dan menyesuaikan.', "Saya guru [mata pelajaran] kelas [kelas], [jumlah] siswa, waktu [menit] menit.\nTujuan belajar: [tujuan].\nAlat yang ada: [papan tulis, proyektor, tanpa internet].\n\nBeri 3 pilihan kegiatan inti yang berbeda. Untuk tiap pilihan tulis pembagian waktu, yang dikerjakan siswa, dan cara saya tahu mereka sudah paham."],
                    ['Soal bertingkat dan rubrik', 'Satu kelas punya kemampuan berbeda. AI membantu membuat soal dari materi yang sama dalam tiga tingkat, lengkap dengan rubrik penilaian.', "Dari materi ini:\n[tempel materi]\n\nBuat 9 soal: 3 mudah, 3 sedang, 3 menantang. Tiap soal disertai kunci, alasan jawabannya, dan kesalahan yang sering dibuat siswa. Lalu buat rubrik 4 tingkat untuk soal uraian. Tandai bagian yang perlu saya periksa ulang."],
                    ['Umpan balik tulisan siswa', 'Memberi komentar rinci untuk puluhan karangan menyita waktu. AI menyiapkan draf komentar berdasarkan rubrikmu; nilai tetap dari guru.', "Ini rubrik saya:\n[tempel rubrik]\n\nIni tulisan siswa, tanpa nama:\n[tempel tulisan]\n\nTulis 2 hal yang sudah baik dan 2 hal yang perlu diperbaiki, masing-masing dengan kutipan kalimatnya. Pakai bahasa untuk siswa kelas [kelas]. Jangan memberi nilai dan jangan menulis ulang karangannya."],
                    ['Teman belajar siswa', 'AI yang langsung memberi jawaban membuat siswa berhenti berpikir. Prompt ini meminta AI bertanya balik sampai siswa menemukan jawabannya sendiri.', "Jadilah tutor [mata pelajaran] untuk saya, siswa kelas [kelas].\nSoalnya: [tempel soal]\n\nJangan beri jawabannya. Ajukan satu pertanyaan pancingan, tunggu jawaban saya, lalu lanjutkan. Kalau saya salah, tunjukkan langkah yang keliru. Setelah selesai, beri satu soal serupa untuk latihan."],
                    ['Surat dan pengumuman', 'Tata usaha menulis surat serupa berkali-kali. AI membuat draf yang jelas untuk orang tua, dengan data yang sudah kamu siapkan.', "Tulis surat pemberitahuan untuk orang tua siswa.\nAcara: [nama]\nHari, jam, tempat: [isi]\nYang perlu dibawa atau dibayar: [isi]\nBatas konfirmasi: [tanggal]\n\nBuat dua versi: surat resmi satu halaman, dan pesan WhatsApp maksimal 80 kata. Jangan menambah informasi yang tidak saya tulis."],
                ],
                'jaga' => [
                    ['Data siswa', 'Jangan menempelkan nama, nilai, foto, atau data kesehatan siswa ke layanan AI.'],
                    ['Batas usia', 'Tiap layanan AI punya batas umur. Cek aturannya dan libatkan orang tua sebelum siswa memakainya.'],
                    ['Isi materi', 'AI bisa mengarang fakta dan sumber. Guru memeriksa materi sebelum dipakai di kelas.'],
                ],
                'ajakan' => ['Mau mengadakan sesi di sekolahmu?', 'Ajak Terratai untuk pelatihan guru atau kelas pengenalan AI bagi siswa.'],
            ],
        ];
    }
}
