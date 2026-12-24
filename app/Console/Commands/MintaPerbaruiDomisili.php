<?php

namespace App\Console\Commands;

use App\Models\LogAudit;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Audit;
use App\Support\Situs;
use Illuminate\Console\Command;

/**
 * Minta anggota memilih domisili sampai kecamatan (fitur wilayah Kemendagri). Sasaran: anggota aktif + akun impor
 * Google Form yang belum punya kode kecamatan. Sekali per orang (dicatat di log audit), aman dijalankan ulang.
 */
class MintaPerbaruiDomisili extends Command
{
    protected $signature = 'anggota:minta-domisili {--uji : Hitung penerima saja, tidak mengirim}';

    protected $description = 'Kirim email ke anggota yang belum memilih domisili sampai kecamatan';

    private const AKSI = 'anggota.minta_domisili';

    public function handle(Situs $situs): int
    {
        $sudah = LogAudit::where('aksi', self::AKSI)->where('subjek_tipe', 'User')->pluck('subjek_id');
        $penerima = User::query()->bersurvei()
            ->where(fn ($q) => $q->whereNull('kode_wilayah')->orWhereRaw('length(kode_wilayah) < 8'))
            ->whereNotIn('id', $sudah)->orderBy('id')->get();
        $impor = $penerima->filter(fn (User $u) => $u->menungguKonfirmasi())->count();
        $this->info("Penerima: {$penerima->count()} ({$impor} akun impor Google Form belum konfirmasi, ".($penerima->count() - $impor).' anggota aktif).');
        if ($this->option('uji') || $penerima->isEmpty()) {
            return self::SUCCESS;
        }

        foreach ($penerima as $u) {
            $u->notify($u->menungguKonfirmasi() ? $this->untukImpor($situs) : $this->untukAnggota($situs));
            Audit::catat(self::AKSI, $u, ['lewat' => 'cli']);
        }
        $this->info("Masuk antrean: {$penerima->count()} email (terkirim lewat cron queue:work dalam ±1 menit).");

        return self::SUCCESS;
    }

    private function untukAnggota(Situs $situs): Pemberitahuan
    {
        return new Pemberitahuan('Perbarui domisilimu di '.$situs->nama_komunitas, [
            'Situs komunitas baru saja diperbarui. Sekarang domisili bisa dipilih sampai tingkat kecamatan (Provinsi → Kabupaten/Kota → Kecamatan), memakai data wilayah resmi Kemendagri.',
            'Pengurus memakai data ini untuk memilih lokasi meetup yang paling dekat dengan sebagian besar anggota.',
            'Caranya: masuk dengan akun Google, buka Profil & privasi, ketik nama kecamatanmu di kotak "Cari cepat", lalu simpan. Kurang dari satu menit.',
            'Di direktori anggota hanya kabupaten/kota yang tampil. Kecamatan hanya dilihat pengurus.',
        ], route('saya.profil'), 'Perbarui domisili');
    }

    private function untukImpor(Situs $situs): Pemberitahuan
    {
        return new Pemberitahuan('Lengkapi profilmu di '.$situs->nama_komunitas, [
            'Terima kasih sudah mengisi survei Google Form '.$situs->nama_komunitas.'. Jawabanmu sudah kami pindahkan ke situs komunitas yang baru.',
            'Masuk dengan akun Google yang sama dengan email ini, cek datanya, lalu pilih domisili sampai kecamatan (ada kotak "Cari cepat" supaya lebih mudah). Kurang dari dua menit.',
            'Setelah itu kamu bisa mendaftar acara, mendapat sertifikat, dan melihat tautan grup WhatsApp anggota di dasbor.',
            'Profilmu sudah tampil di direktori anggota (nama, profesi, kabupaten/kota, dan minat). Nomor WhatsApp, email, dan usia tidak pernah tampil. Kalau tidak mau tampil, hilangkan centangnya di bagian Privasi.',
        ], route('saya.profil.awal'), 'Lengkapi profil');
    }
}
