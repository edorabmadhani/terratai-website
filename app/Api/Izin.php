<?php

namespace App\Api;

use App\Models\User;

/**
 * Kelompok izin token API/MCP. Bawaan: semua mati. Sebuah izin hanya bisa dicentang jika pemilik token
 * punya Gate panel yang sesuai, dan Gate itu dicek ulang di setiap permintaan (turun peran = izin hilang).
 */
class Izin
{
    public const BACA = 'baca';

    public const DAFTAR = [
        'baca' => ['label' => 'Baca', 'keterangan' => 'Membaca semua fitur panel sesuai peranmu (tanpa WA, email, dan usia anggota).', 'gate' => 'akses-admin'],
        'anggota-pribadi' => ['label' => 'Data pribadi anggota', 'keterangan' => 'Ikut membaca email, WhatsApp, usia, dan kontak pengaju kemitraan.', 'gate' => 'lihat-data-pribadi'],
        'cek-email' => ['label' => 'Cek email anggota', 'keterangan' => 'Hanya menjawab apakah satu email sudah menjadi anggota. Tidak bisa membaca data lain. Cocok untuk bot atau aplikasi luar.', 'gate' => 'lihat-data-pribadi'],
        'acara' => ['label' => 'Acara & peserta', 'keterangan' => 'Buat/ubah/hapus program, buat/ubah/batalkan acara, presensi, keluarkan peserta, terbitkan/cabut sertifikat, hapus foto kegiatan.', 'gate' => 'kelola-acara'],
        'konten' => ['label' => 'Konten', 'keterangan' => 'Moderasi & ubah karya, tulis/moderasi blog, hapus komentar, periksa ulang moderasi AI.', 'gate' => 'kelola-konten'],
        'voting' => ['label' => 'Voting', 'keterangan' => 'Buat, ubah, tutup, hapus voting.', 'gate' => 'kelola-voting'],
        'email' => ['label' => 'Kirim email', 'keterangan' => 'Kirim email ke satu anggota, peserta acara, atau semua anggota (sesuai hak). Tidak bisa ditarik.', 'gate' => 'akses-email'],
        'kemitraan' => ['label' => 'Kemitraan', 'keterangan' => 'Ubah status/catatan dan hapus pengajuan kemitraan.', 'gate' => 'kelola-kemitraan'],
        'pembayaran' => ['label' => 'Pembayaran (uang)', 'keterangan' => 'Tandai lunas, tolak bukti, catat refund. Wajib alasan.', 'gate' => 'kelola-pembayaran'],
        'anggota-kelola' => ['label' => 'Kelola anggota', 'keterangan' => 'Ubah peran dan blokir anggota. Wajib alasan.', 'gate' => 'kelola-anggota'],
        'kepengurusan' => ['label' => 'Kepengurusan', 'keterangan' => 'Undang, batalkan undangan, dan copot pengurus (hak panel ikut jabatan), putuskan chapter. Wajib alasan.', 'gate' => 'kelola-kepengurusan'],
        'pengaturan' => ['label' => 'Pengaturan situs', 'keterangan' => 'Ubah pengaturan situs (termasuk rekening/QRIS) dan mode moderasi AI.', 'gate' => 'kelola-pengaturan'],
    ];

    /** Izin yang boleh dicentang pengguna ini (sesuai Gate-nya sekarang). @return array<string, array> */
    public static function untuk(User $user): array
    {
        return array_filter(self::DAFTAR, fn ($i) => $user->can($i['gate']));
    }

    /** Buang izin tak dikenal / tak berhak. @param list<string> $izin @return list<string> */
    public static function saring(User $user, array $izin): array
    {
        return array_values(array_intersect(array_keys(self::untuk($user)), $izin));
    }
}
