<?php

namespace App\Api;

use App\Models\Acara;
use App\Models\Artikel;
use App\Models\Chapter;
use App\Models\JabatanPengurus;
use App\Models\Karya;
use App\Models\Komentar;
use App\Models\Pembayaran;
use App\Models\PendaftaranAcara;
use App\Models\PeriodeKepengurusan;
use App\Models\PermintaanKemitraan;
use App\Models\Program;
use App\Models\Sertifikat;
use App\Models\SiaranEmail;
use App\Models\User;
use App\Models\Voting;
use App\Support\Minat;
use Illuminate\Pagination\LengthAwarePaginator;

/**
 * Bentuk data keluaran API. Daftar kolom ditulis eksplisit: kolom baru di model tidak ikut keluar tanpa sengaja.
 * Email, WA, usia, nama wali, dan kontak pengaju kemitraan hanya keluar jika $k->bolehPribadi().
 */
class Bentuk
{
    public static function waktu($t): ?string
    {
        return $t?->toIso8601String();
    }

    public static function halaman(LengthAwarePaginator $h, callable $peta): array
    {
        return [
            'item' => collect($h->items())->map($peta)->values()->all(),
            'halaman' => $h->currentPage(),
            'per_halaman' => $h->perPage(),
            'total' => $h->total(),
            'halaman_terakhir' => $h->lastPage(),
        ];
    }

    /** Ringkas: dipakai di daftar mana pun yang menyebut seseorang. */
    public static function orang(?User $u, Konteks $k): ?array
    {
        if (! $u) {
            return null;
        }

        return [
            'id' => $u->id,
            'nama' => $u->trashed() ? 'Anggota terhapus' : $u->nama,
            'username' => $u->username,
            'peran' => $u->peran,
        ] + ($k->bolehPribadi() && ! $u->trashed() ? ['email' => $u->email, 'wa' => $u->wa] : []);
    }

    public static function anggota(User $u, Konteks $k, bool $lengkap = false): array
    {
        $data = [
            'id' => $u->id,
            'nama' => $u->nama,
            'username' => $u->username,
            'peran' => $u->peran,
            'peran_label' => $u->peranLabel(),
            'wilayah' => $u->wilayahPublik() ?: null,
            'profesi' => $u->profesi,
            'profil_lengkap' => $u->profil_lengkap_at !== null,
            'dari_impor_survei' => $u->diimpor_at !== null && $u->profil_lengkap_at === null,
            'diblokir' => $u->diblokir_at !== null,
            'tampil_di_direktori' => (bool) $u->tampil_di_direktori,
            'bergabung_at' => self::waktu($u->created_at),
            'terakhir_masuk_at' => self::waktu($u->terakhir_masuk_at),
        ];
        if ($lengkap) {
            $data += [
                'bio' => $u->bio,
                'minat' => $u->minat->map(fn ($m) => ['kategori' => $m->kategori, 'label' => Minat::label($m->kategori), 'level' => $m->level, 'prioritas' => (bool) $m->prioritas])->values()->all(),
                'tools' => $u->tools ?? [],
                'topik_lain' => $u->topik_lain,
                'harapan' => $u->harapan,
                'format_meetup' => $u->format_meetup,
                'hari' => $u->hari ?? [],
                'waktu' => $u->waktu ?? [],
                'bersedia_pemateri' => $u->bersedia_pemateri,
                'topik_pemateri' => $u->topik_pemateri,
                'bersedia_pengurus' => $u->bersedia_pengurus,
            ];
        }
        if ($k->bolehPribadi()) {
            $data += [
                'email' => $u->email,
                'wa' => $u->wa,
                'instagram' => $u->instagram,
                'rentang_usia' => $u->rentang_usia,
                'nama_wali' => $u->nama_wali,
            ];
        }

        return $data;
    }

    public static function acara(Acara $a, bool $lengkap = false): array
    {
        $data = [
            'id' => $a->id,
            'slug' => $a->slug,
            'judul' => $a->judul,
            'status' => $a->status,
            'mulai_at' => self::waktu($a->mulai_at),
            'selesai_at' => self::waktu($a->selesai_at),
            'format' => $a->format,
            'lokasi' => $a->lokasi,
            'harga' => (int) $a->harga,
            'kuota' => $a->kuota,
            'terisi' => isset($a->kursi_terpakai) ? (int) $a->kursi_terpakai : null,
            'daftar_tunggu' => isset($a->daftar_tunggu) ? (int) $a->daftar_tunggu : null,
            'url' => $a->url(),
        ];
        if ($lengkap) {
            $data += [
                'ringkasan' => $a->ringkasan,
                'deskripsi' => $a->deskripsi,
                'peta_url' => $a->peta_url,
                'tautan_online' => $a->tautan_online,
                'batas_bayar_jam' => (int) $a->batas_bayar_jam,
                'batas_refund_at' => self::waktu($a->batas_refund_at),
                'sertifikat_aktif' => (bool) $a->sertifikat_aktif,
                'program_id' => $a->program_id,
                'kategori' => $a->kategori,
                'level' => $a->level,
                'foto' => $a->foto,
                'pemateri' => $a->pemateri->map(fn ($p) => ['id' => $p->id, 'nama' => $p->nama, 'topik' => $p->topik, 'anggota_id' => $p->user_id])->values()->all(),
            ];
        }

        return $data;
    }

    public static function pendaftaran(PendaftaranAcara $p, Konteks $k): array
    {
        return [
            'id' => $p->id,
            'anggota' => self::orang($p->user, $k),
            'status' => $p->status,
            'status_label' => $p->statusLabel(),
            'hadir' => $p->hadir_at !== null,
            'hadir_at' => self::waktu($p->hadir_at),
            'mendaftar_at' => self::waktu($p->created_at),
            'pembayaran' => $p->pembayaran ? ['id' => $p->pembayaran->id, 'status' => $p->pembayaran->status, 'total' => (int) $p->pembayaran->total] : null,
        ];
    }

    public static function pembayaran(Pembayaran $p, Konteks $k): array
    {
        return [
            'id' => $p->id,
            'nomor' => $p->nomor(),
            'acara' => $p->pendaftaran?->acara ? ['id' => $p->pendaftaran->acara->id, 'judul' => $p->pendaftaran->acara->judul] : null,
            'anggota' => self::orang($p->user, $k),
            'harga' => (int) $p->harga,
            'kode_unik' => (int) $p->kode_unik,
            'total' => (int) $p->total,
            'status' => $p->status,
            'status_label' => $p->statusLabel(),
            'ada_bukti' => (bool) $p->bukti_berkas,
            'bukti_diunggah_at' => self::waktu($p->bukti_diunggah_at),
            'batas_bayar_at' => self::waktu($p->batas_bayar_at),
            'dibayar_at' => self::waktu($p->dibayar_at),
            'dikembalikan_at' => self::waktu($p->dikembalikan_at),
            'catatan' => $p->catatan,
        ];
    }

    public static function sertifikat(Sertifikat $s): array
    {
        return [
            'id' => $s->id,
            'nomor' => $s->nomor,
            'peran' => $s->peran,
            'nama_tercetak' => $s->nama_tercetak,
            'diterbitkan_at' => self::waktu($s->diterbitkan_at),
            'dicabut_at' => self::waktu($s->dicabut_at),
            'alasan_cabut' => $s->alasan_cabut,
            'url_verifikasi' => route('sertifikat.verifikasi', $s->kode_verifikasi),
        ];
    }

    public static function karya(Karya $x, Konteks $k, bool $lengkap = false): array
    {
        return [
            'id' => $x->id,
            'slug' => $x->slug,
            'judul' => $x->judul,
            'ringkasan' => $x->ringkasan,
            'kategori' => $x->kategori,
            'status' => $x->status,
            'catatan_moderasi' => $x->catatan_moderasi,
            'pembuat' => self::orang($x->pembuat, $k),
            'tautan' => $x->tautan,
            'foto' => $x->foto,
            'url' => $x->status === Karya::TAYANG ? $x->url() : null,
            'diubah_at' => self::waktu($x->updated_at),
        ] + ($lengkap ? ['deskripsi' => $x->deskripsi] : []);
    }

    public static function artikel(Artikel $x, Konteks $k, bool $lengkap = false): array
    {
        return [
            'id' => $x->id,
            'slug' => $x->slug,
            'judul' => $x->judul,
            'ringkasan' => $x->ringkasan,
            'kategori' => $x->kategori,
            'status' => $x->status,
            'status_label' => $x->statusLabel(),
            'terbit_at' => self::waktu($x->terbit_at),
            'catatan_moderasi' => $x->catatan_moderasi,
            'penulis' => self::orang($x->penulis, $k),
            'acara_id' => $x->acara_id,
            'foto_sampul' => $x->foto_sampul,
            'url' => $x->sudahTerbit() ? $x->url() : null,
            'diubah_at' => self::waktu($x->updated_at),
        ] + ($lengkap ? ['isi' => $x->isi] : []);
    }

    public static function komentar(Komentar $x, Konteks $k): array
    {
        return [
            'id' => $x->id,
            'tipe' => $x->tipe,
            'objek_id' => $x->objek_id,
            'penulis' => self::orang($x->penulis, $k),
            'isi' => $x->isi,
            'dibuat_at' => self::waktu($x->created_at),
        ];
    }

    public static function siaran(SiaranEmail $x, Konteks $k): array
    {
        return [
            'id' => $x->id,
            'sasaran' => $x->sasaran,
            'sasaran_label' => $x->sasaranLabel(),
            'penerima' => $x->sasaran === SiaranEmail::ANGGOTA ? self::orang($x->penerima, $k) : null,
            'acara_id' => $x->acara_id,
            'status_peserta' => $x->status_peserta,
            'subjek' => $x->subjek,
            'isi' => $x->isi,
            'tautan' => $x->tautan,
            'label_tautan' => $x->label_tautan,
            'jumlah_penerima' => (int) $x->jumlah_penerima,
            'pengirim' => self::orang($x->pengirim, $k),
            'dikirim_at' => self::waktu($x->created_at),
        ];
    }

    public static function voting(Voting $v, bool $lengkap = false): array
    {
        $data = [
            'id' => $v->id,
            'slug' => $v->slug,
            'judul' => $v->judul,
            'status' => $v->status,
            'status_label' => $v->statusLabel(),
            'jenis' => $v->jenis,
            'maks_pilihan' => $v->maks_pilihan,
            'rahasia' => (bool) $v->rahasia,
            'tampil_hasil' => $v->tampil_hasil,
            'mulai_at' => self::waktu($v->mulai_at),
            'selesai_at' => self::waktu($v->selesai_at),
            'dibuka' => $v->dibuka(),
            'jumlah_pemilih' => isset($v->pemilih_count) ? (int) $v->pemilih_count : null,
        ];
        if ($lengkap) {
            $data += [
                'deskripsi' => $v->deskripsi,
                'gambar' => $v->gambar,
                'opsi' => $v->opsi->map(fn ($o) => ['id' => $o->id, 'label' => $o->label, 'gambar' => $o->gambar, 'jumlah' => (int) $o->jumlah])->values()->all(),
            ];
        }

        return $data;
    }

    public static function periode(PeriodeKepengurusan $x): array
    {
        return ['id' => $x->id, 'nama' => $x->nama, 'mulai' => $x->mulai->toDateString(), 'selesai' => $x->selesai->toDateString(), 'berjalan' => $x->sedangBerjalan()];
    }

    public static function jabatan(JabatanPengurus $x, Konteks $k): array
    {
        return [
            'id' => $x->id,
            'periode_id' => $x->periode_id,
            'jabatan' => $x->jabatan,
            'label' => $x->label(),
            'koordinator' => $x->koordinator,
            'anggota_id' => $x->user_id,
            'nama' => $x->user?->nama,
            'status' => $x->status,
            'status_label' => $x->statusLabel(),
            'tampil_di_beranda' => $x->setuju_tampil_at !== null,
            'diundang_oleh' => $x->pengundang?->nama,
            'diundang_at' => self::waktu($x->created_at),
            'kedaluwarsa_at' => self::waktu($x->kedaluwarsa_at),
            'diterima_at' => self::waktu($x->diterima_at),
            'berakhir_at' => self::waktu($x->berakhir_at),
            'alasan_berakhir' => $x->alasan_berakhir,
        ] + ($k->bolehPribadi() ? ['wa' => $x->user?->wa] : []);
    }

    public static function kemitraan(PermintaanKemitraan $x, Konteks $k): array
    {
        return [
            'id' => $x->id,
            'nama' => $x->nama,
            'lembaga' => $x->lembaga,
            'jenis_lembaga' => $x->jenis_lembaga,
            'kebutuhan' => $x->kebutuhan,
            'pesan' => $x->pesan,
            'status' => $x->status,
            'status_label' => $x->statusLabel(),
            'catatan_internal' => $x->catatan_internal,
            'ditangani_oleh' => $x->penangan?->nama,
            'masuk_at' => self::waktu($x->created_at),
        ] + ($k->bolehPribadi() ? ['email' => $x->email, 'wa' => $x->wa] : []);
    }

    public static function program(Program $x): array
    {
        return $x->only('id', 'slug', 'nama', 'ringkasan', 'untuk_siapa', 'bentuk', 'hasil', 'deskripsi', 'ikon', 'ajakan', 'status', 'urutan') + [
            'status_label' => $x->statusLabel(),
            'jumlah_acara' => (int) $x->acara_count,
            'url' => $x->url(),
        ];
    }

    public static function chapter(Chapter $x, Konteks $k): array
    {
        return [
            'id' => $x->id,
            'kode_wilayah' => $x->kode_wilayah,
            'daerah' => $x->namaDaerah(),
            'provinsi' => $x->namaProvinsi(),
            'status' => $x->status,
            'status_label' => $x->statusLabel(),
            'jumlah_peminat' => $x->jumlah_peminat,
            'alasan' => $x->alasan,
            'rencana' => $x->rencana,
            'pesan' => $x->pesan,
            'pengaju' => $x->pengaju?->nama,
            'ditangani_oleh' => $x->penangan?->nama,
            'masuk_at' => self::waktu($x->created_at),
            'diputuskan_at' => self::waktu($x->diputuskan_at),
        ] + ($k->bolehPribadi() ? ['email' => $x->pengaju?->email, 'wa' => $x->pengaju?->wa] : []);
    }
}
