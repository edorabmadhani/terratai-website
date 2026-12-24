<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Jabatan satu anggota dalam satu periode kepengurusan. Status: diundang → aktif / ditolak / dibatalkan → berakhir.
 * Hak panel pengurus diturunkan dari jabatan aktif di periode yang sedang berjalan (lihat HAK dan User::punyaHak()).
 * Status HANYA diubah lewat App\Services\LayananKepengurusan.
 */
class JabatanPengurus extends Model
{
    protected $table = 'jabatan_pengurus';

    public const DIUNDANG = 'diundang';

    public const AKTIF = 'aktif';

    public const DITOLAK = 'ditolak';

    public const DIBATALKAN = 'dibatalkan';

    public const BERAKHIR = 'berakhir';

    public const STATUS = [
        self::DIUNDANG => 'Menunggu jawaban',
        self::AKTIF => 'Aktif',
        self::DITOLAK => 'Menolak',
        self::DIBATALKAN => 'Undangan dibatalkan',
        self::BERAKHIR => 'Berakhir',
    ];

    public const MASA_UNDANGAN_HARI = 7;

    /** Jabatan inti: satu orang per periode. */
    public const INTI = ['ketua' => 'Ketua', 'sekretaris' => 'Sekretaris Jenderal', 'bendahara' => 'Bendahara'];

    /** Divisi: satu koordinator + anggota divisi. */
    public const DIVISI = [
        'akademi' => 'Akademi & Edukasi',
        'build-tech' => 'Build & Tech',
        'kemitraan' => 'Kemitraan & Sponsorship',
        'event' => 'Event',
        'media' => 'Media & Content',
        'member-care' => 'Member Care',
    ];

    /** Hak yang didapat semua pengurus berjabatan. */
    public const HAK_DASAR = ['akses-admin', 'lihat-ringkasan'];

    /**
     * Hak panel per jabatan (nama Gate di AppServiceProvider). Mengubah daftar ini = mengubah RBAC;
     * dijaga KepengurusanTest. Superadmin/admin tetap punya semua hak lewat peran.
     */
    public const HAK = [
        'ketua' => ['kelola-acara', 'kelola-konten', 'kelola-sertifikat', 'kelola-kemitraan', 'kelola-voting', 'lihat-data-pribadi',
            'kelola-pembayaran', 'kelola-anggota', 'kelola-pengaturan', 'ekspor-data', 'kelola-kepengurusan', 'kirim-email', 'lihat-peta-minat'],
        'sekretaris' => ['lihat-data-pribadi', 'kelola-voting', 'ekspor-data', 'kelola-kepengurusan', 'kirim-email'],
        'bendahara' => ['kelola-pembayaran', 'ekspor-data'],
        'akademi' => ['kelola-acara', 'kelola-sertifikat', 'kelola-konten', 'lihat-peta-minat'],
        'build-tech' => ['kelola-konten'],
        'kemitraan' => ['kelola-kemitraan'],
        'event' => ['kelola-acara', 'kelola-sertifikat', 'lihat-data-pribadi', 'kelola-lomba', 'lihat-peta-minat'],
        'media' => ['kelola-konten', 'kelola-lomba'],
        'member-care' => ['lihat-data-pribadi', 'kelola-konten'],
    ];

    /** Keterangan hak untuk anggota yang diundang (bahasa awam). */
    public const KETERANGAN_HAK = [
        'akses-admin' => 'Masuk panel pengurus',
        'lihat-ringkasan' => 'Melihat ringkasan & minat anggota',
        'lihat-peta-minat' => 'Melihat peta minat dan nama anggota per minat (tanpa kontak)',
        'kelola-acara' => 'Membuat dan mengelola acara, peserta, kehadiran, foto kegiatan',
        'kelola-sertifikat' => 'Menerbitkan dan mencabut sertifikat',
        'kelola-konten' => 'Moderasi karya, tulisan blog, dan komentar',
        'kelola-kemitraan' => 'Menangani pengajuan kemitraan',
        'kelola-voting' => 'Membuat dan menutup voting',
        'kelola-lomba' => 'Mengelola lomba: peserta, rekap nilai juri, finalis, pengumuman',
        'lihat-data-pribadi' => 'Melihat kontak anggota (email, WhatsApp)',
        'kelola-pembayaran' => 'Memverifikasi pembayaran dan refund',
        'kelola-anggota' => 'Mengelola daftar anggota',
        'kelola-pengaturan' => 'Mengubah pengaturan situs',
        'ekspor-data' => 'Mengunduh data (CSV)',
        'kelola-kepengurusan' => 'Mengundang dan mencopot pengurus',
        'kirim-email' => 'Mengirim email ke anggota (satu orang atau semua anggota)',
    ];

    protected function casts(): array
    {
        return [
            'koordinator' => 'boolean',
            'kedaluwarsa_at' => 'datetime',
            'diterima_at' => 'datetime',
            'setuju_tampil_at' => 'datetime',
            'berakhir_at' => 'datetime',
        ];
    }

    /** @return array<string, string> */
    public static function semuaJabatan(): array
    {
        return self::INTI + self::DIVISI;
    }

    public static function inti(string $jabatan): bool
    {
        return array_key_exists($jabatan, self::INTI);
    }

    /** @return list<string> */
    public static function hakUntuk(string $jabatan): array
    {
        return array_values(array_unique([...self::HAK_DASAR, ...(self::HAK[$jabatan] ?? [])]));
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<PeriodeKepengurusan, $this> */
    public function periode(): BelongsTo
    {
        return $this->belongsTo(PeriodeKepengurusan::class, 'periode_id');
    }

    /** @return BelongsTo<User, $this> */
    public function pengundang(): BelongsTo
    {
        return $this->belongsTo(User::class, 'diundang_oleh');
    }

    /** Jabatan aktif di periode yang sedang berjalan. */
    public function scopeBerlaku(Builder $q): Builder
    {
        $hariIni = now()->toDateString();

        return $q->where('status', self::AKTIF)
            ->whereHas('periode', fn ($p) => $p->whereDate('mulai', '<=', $hariIni)->whereDate('selesai', '>=', $hariIni));
    }

    /** Undangan yang masih bisa dijawab. */
    public function scopeMenunggu(Builder $q): Builder
    {
        return $q->where('status', self::DIUNDANG)->where('kedaluwarsa_at', '>', now());
    }

    /** Mengisi kursi: aktif, atau undangan yang belum kedaluwarsa. */
    public function scopeMengisi(Builder $q): Builder
    {
        return $q->where(fn ($w) => $w->where('status', self::AKTIF)
            ->orWhere(fn ($u) => $u->where('status', self::DIUNDANG)->where('kedaluwarsa_at', '>', now())));
    }

    public function label(): string
    {
        $nama = self::semuaJabatan()[$this->jabatan] ?? $this->jabatan;
        if (self::inti($this->jabatan)) {
            return $nama;
        }

        return ($this->koordinator ? 'Koordinator ' : 'Anggota divisi ').$nama;
    }

    public function menunggu(): bool
    {
        return $this->status === self::DIUNDANG && $this->kedaluwarsa_at?->isFuture();
    }

    public function statusLabel(): string
    {
        if ($this->status === self::DIUNDANG && ! $this->menunggu()) {
            return 'Undangan kedaluwarsa';
        }

        return self::STATUS[$this->status] ?? $this->status;
    }

    /** Nomor WA profil untuk ditampilkan publik (0812-3456-7890), hanya bila pemiliknya setuju tampil. */
    public function nomorPublik(): ?string
    {
        $wa = (string) $this->user?->wa;
        if (! $this->setuju_tampil_at || ! preg_match('/^628[0-9]{7,12}$/', $wa)) {
            return null;
        }
        $lokal = '0'.substr($wa, 2);

        return implode('-', array_filter([substr($lokal, 0, 4), substr($lokal, 4, 4), substr($lokal, 8)]));
    }

    public function tautanWa(): ?string
    {
        return $this->nomorPublik() ? 'https://wa.me/'.$this->user->wa : null;
    }

    /** Urutan tampil: inti dulu (ketua, sekretaris, bendahara), lalu divisi; koordinator di atas anggota divisi. */
    public function urutan(): int
    {
        $posisi = array_search($this->jabatan, array_keys(self::semuaJabatan()), true);

        return (($posisi === false ? 99 : $posisi) * 10) + ($this->koordinator ? 0 : 1);
    }
}
