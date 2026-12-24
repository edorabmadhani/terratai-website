<?php

namespace App\Services;

use App\Models\Acara;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Situs;

/** Email sambutan anggota: sekali per akun, dipakai saat profil pertama lengkap dan oleh perintah anggota:kirim-sambutan. */
class LayananSambutan
{
    public function __construct(private Situs $situs) {}

    /** Klaim atomik lewat disambut_at agar kiriman ganda (dua tab, perintah diulang) tidak terjadi. */
    public function kirim(User $user): bool
    {
        if (User::whereKey($user->id)->whereNull('disambut_at')->update(['disambut_at' => now()]) === 0) {
            return false;
        }
        $acara = Acara::query()->mendatang()->where('status', Acara::TERBIT)->first();

        $user->notify(new Pemberitahuan(
            'Selamat datang di '.$this->situs->nama_komunitas.'!',
            array_values(array_filter([
                'Terima kasih sudah bergabung. Profilmu sudah tersimpan, dan sekarang kamu resmi jadi anggota '.$this->situs->nama_komunitas.'.',
                $acara ? 'Acara terdekat: '.$acara->judul.' ('.$acara->waktuLabel().'). Detail dan pendaftaran: '.$acara->url() : null,
                'Di dasbor anggota kamu bisa:',
                $this->situs->waGrup() ? '• Gabung grup WhatsApp anggota (tautannya hanya ada di dasbor).' : null,
                '• Daftar acara, lalu unduh sertifikat setelah hadir.',
                '• Memamerkan karya AI-mu dan menulis di blog komunitas.',
                '• Mengatur profil dan privasi, termasuk tampil atau tidak di direktori anggota.',
                'Ada pertanyaan? Balas saja email ini.',
            ])),
            route('saya.dasbor'),
            'Buka dasbor anggota',
        ));

        return true;
    }
}
