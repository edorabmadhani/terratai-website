<?php

namespace App\Models;

use App\Support\Domisili;
use App\Support\Survei;
use App\Support\Wilayah;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;

/** Anggota komunitas. Login hanya lewat Google; peran diperiksa lewat Gate di AppServiceProvider. */
#[Guarded(['id', 'peran', 'google_id', 'diblokir_at'])]
#[Hidden(['remember_token', 'google_id'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, SoftDeletes;

    public const ANGGOTA = 'anggota';

    public const PENGURUS = 'pengurus';

    public const ADMIN = 'admin';

    public const SUPERADMIN = 'superadmin';

    public const PERAN = [self::ANGGOTA, self::PENGURUS, self::ADMIN, self::SUPERADMIN];

    protected static function booted(): void
    {
        // Area peta beranda diturunkan dari kecamatan; kode kabupaten saja (data lama) tidak mengubah domisili lama
        static::saving(function (User $u) {
            if ($u->isDirty('kode_wilayah') && strlen((string) $u->kode_wilayah) === 8) {
                $u->domisili = Domisili::dariKode($u->kode_wilayah);
            }
        });
    }

    /** "Purwokerto", "Banyumas", "Kota Semarang" — yang boleh tampil di halaman publik. */
    public function wilayahPublik(): string
    {
        return Wilayah::labelPublik($this->kode_wilayah, $this->domisili);
    }

    protected function casts(): array
    {
        return [
            'tools' => 'array',
            'hari' => 'array',
            'waktu' => 'array',
            'tampil_di_direktori' => 'boolean',
            'tampil_instagram' => 'boolean',
            'tolak_siaran_at' => 'datetime',
            'profil_lengkap_at' => 'datetime',
            'setuju_privasi_at' => 'datetime',
            'setuju_wali_at' => 'datetime',
            'diimpor_at' => 'datetime',
            'disambut_at' => 'datetime',
            'diblokir_at' => 'datetime',
            'terakhir_masuk_at' => 'datetime',
        ];
    }

    public const LABEL_PERAN = [self::ANGGOTA => 'Anggota', self::PENGURUS => 'Pengurus', self::ADMIN => 'Admin', self::SUPERADMIN => 'Superadmin'];

    /** @return HasMany<MinatAnggota, $this> */
    public function minat(): HasMany
    {
        return $this->hasMany(MinatAnggota::class);
    }

    /** @return HasMany<PendaftaranAcara, $this> */
    public function pendaftaran(): HasMany
    {
        return $this->hasMany(PendaftaranAcara::class);
    }

    /** @return HasMany<Sertifikat, $this> */
    public function sertifikat(): HasMany
    {
        return $this->hasMany(Sertifikat::class);
    }

    /** @return HasMany<Karya, $this> */
    public function karya(): HasMany
    {
        return $this->hasMany(Karya::class);
    }

    /** @return HasMany<Artikel, $this> */
    public function artikel(): HasMany
    {
        return $this->hasMany(Artikel::class);
    }

    /** @return HasMany<JabatanPengurus, $this> */
    public function jabatan(): HasMany
    {
        return $this->hasMany(JabatanPengurus::class);
    }

    /** Hak lama peran "pengurus" tanpa jabatan (diberikan manual lewat ubah peran, sebelum ada kepengurusan). */
    public const HAK_PENGURUS_UMUM = ['akses-admin', 'kelola-acara', 'kelola-konten', 'kelola-sertifikat', 'kelola-kemitraan', 'kelola-voting', 'lihat-ringkasan', 'lihat-data-pribadi'];

    /** @var array{0: ?JabatanPengurus, 1: bool}|null jabatan berlaku + pernah berjabatan, dihitung sekali per objek */
    private ?array $cacheJabatan = null;

    /** Jabatan aktif di periode yang sedang berjalan (null bila tidak berjabatan). */
    public function jabatanBerlaku(): ?JabatanPengurus
    {
        return $this->statusJabatan()[0];
    }

    /** @return array{0: ?JabatanPengurus, 1: bool} */
    private function statusJabatan(): array
    {
        if ($this->cacheJabatan === null) {
            $berlaku = $this->exists ? $this->jabatan()->berlaku()->latest('diterima_at')->first() : null;
            $pernah = $berlaku !== null || ($this->exists && $this->jabatan()->whereIn('status', [JabatanPengurus::AKTIF, JabatanPengurus::BERAKHIR])->exists());
            $this->cacheJabatan = [$berlaku, $pernah];
        }

        return $this->cacheJabatan;
    }

    private ?bool $cacheTerlibat = null;

    public function lupakanJabatan(): void
    {
        $this->cacheJabatan = null;
        $this->cacheTerlibat = null;
    }

    /** Punya jabatan atau undangan (pernah/sedang): menu "Kepengurusan" di /saya muncul. */
    public function terlibatKepengurusan(): bool
    {
        return $this->cacheTerlibat ??= $this->exists && $this->jabatan()->whereIn('status', [JabatanPengurus::AKTIF, JabatanPengurus::BERAKHIR, JabatanPengurus::DIUNDANG])->exists();
    }

    /**
     * Sumber tunggal hak panel (dipakai Gate di AppServiceProvider): admin/superadmin semua hak; pengurus berjabatan
     * sesuai JabatanPengurus::HAK; peran pengurus yang belum pernah berjabatan memakai hak lama.
     */
    public function punyaHak(string $hak): bool
    {
        if ($this->diblokir_at) {
            return false;
        }
        if ($this->tingkat() >= 3) {
            return true;
        }
        [$berlaku, $pernah] = $this->statusJabatan();
        if ($berlaku) {
            return in_array($hak, JabatanPengurus::hakUntuk($berlaku->jabatan), true);
        }

        return $this->peran === self::PENGURUS && ! $pernah && in_array($hak, self::HAK_PENGURUS_UMUM, true);
    }

    /** Anggota yang dihitung di statistik: profil lengkap dan tidak diblokir. */
    public function scopeAktif(Builder $q): Builder
    {
        return $q->whereNotNull('profil_lengkap_at')->whereNull('diblokir_at');
    }

    /**
     * Punya jawaban survei untuk ringkasan minat pengurus: anggota aktif + akun impor Google Form
     * yang belum dikonfirmasi (keduanya tidak diblokir). Statistik PUBLIK tetap hanya aktif().
     */
    public function scopeBersurvei(Builder $q): Builder
    {
        return $q->whereNull('diblokir_at')->where(fn ($w) => $w->whereNotNull('profil_lengkap_at')->orWhereNotNull('diimpor_at'));
    }

    public function menungguKonfirmasi(): bool
    {
        return $this->diimpor_at !== null && $this->profil_lengkap_at === null;
    }

    /**
     * Boleh tampil di direktori publik: aktif atau akun impor Google Form (sudah tergabung, keputusan pengurus
     * 18 Nov 2026), tanda tampil menyala, dan usia diketahui bukan di bawah 18 (usia kosong = tidak tampil).
     */
    public function scopePublik(Builder $q): Builder
    {
        return $q->bersurvei()->where('tampil_di_direktori', true)->where('rentang_usia', '!=', Survei::DI_BAWAH_18);
    }

    public function profilPublik(): bool
    {
        return ($this->profil_lengkap_at !== null || $this->diimpor_at !== null) && $this->diblokir_at === null
            && $this->tampil_di_direktori && $this->rentang_usia !== null && $this->rentang_usia !== Survei::DI_BAWAH_18;
    }

    /** Urutan peran untuk perbandingan hak (anggota 1 … superadmin 4). Pemeriksaan hak tetap lewat Gate. */
    public function tingkat(): int
    {
        return array_search($this->peran, self::PERAN, true) + 1;
    }

    public function peranLabel(): string
    {
        return self::LABEL_PERAN[$this->peran] ?? $this->peran;
    }

    public function profilLengkap(): bool
    {
        return $this->profil_lengkap_at !== null;
    }

    public function diBawah18(): bool
    {
        return $this->rentang_usia === Survei::DI_BAWAH_18;
    }

    public function urlProfil(): ?string
    {
        return $this->profilPublik() && $this->username ? route('anggota.show', $this->username) : null;
    }

    /** Username unik untuk URL profil: "Rina Kartika" → "rina-kartika" (+ angka jika sudah dipakai). */
    public static function buatUsername(string $nama): string
    {
        $dasar = Str::limit(Str::slug($nama), 30, '') ?: 'anggota';
        $calon = $dasar;
        while (self::withTrashed()->where('username', $calon)->exists()) {
            $calon = $dasar.'-'.random_int(100, 9999);
        }

        return $calon;
    }

    /** Nama di halaman publik (karya, blog). Anggota di bawah 18 hanya nama depan. */
    public function namaPublik(): string
    {
        return $this->diBawah18() ? Str::before($this->nama, ' ').' (anggota pelajar)' : $this->nama;
    }

    public function inisial(): string
    {
        return mb_strtoupper(mb_substr($this->nama, 0, 1));
    }
}
