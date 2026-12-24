<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * SATU-SATUNYA jalur unggah gambar. Lapisan pengaman:
 *  1. Validasi Laravel `aturan()`: isi berkas harus JPG/PNG/WebP (dicek dari isi, bukan nama), ukuran ≤ batas.
 *  2. getimagesize dari header: tipe & dimensi dicek SEBELUM didekode (cegah bom dekompresi).
 *  3. Perkiraan memori sebelum dekode (cegah galat fatal "Allowed memory size exhausted").
 *  4. Encode ulang ke WebP: metadata EXIF/GPS dan payload tersembunyi (polyglot PHP/HTML) hilang.
 *  5. Nama berkas acak, ekstensi selalu .webp; bukti transfer di disk privat.
 * Urutan di controller: simpan yang baru DULU, baru hapus yang lama (gagal unggah tidak menghilangkan foto lama).
 */
class PemrosesFoto
{
    /** Batas aplikasi (KB). Batas efektif = yang terkecil antara ini dan batas unggah PHP server. */
    public const MAKS_KB = 5120;

    private const MAKS_PIKSEL = 25_000_000;

    private const MAKS_SISI = 12_000;

    /** Batas atas kenaikan memory_limit sementara saat mendekode gambar besar. */
    private const MAKS_MEMORI = 512 * 1024 * 1024;

    /** Aturan validasi untuk semua bidang gambar. */
    public static function aturan(): array
    {
        return ['file', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.self::maksKb()];
    }

    public static function maksKb(): int
    {
        $server = (int) floor(min(self::keByte(ini_get('upload_max_filesize')), self::keByte(ini_get('post_max_size')) - 512 * 1024) / 1024);

        return $server > 0 ? min(self::MAKS_KB, $server) : self::MAKS_KB;
    }

    /** Contoh: "5 MB", untuk teks bantuan & pesan galat. */
    public static function maksLabel(): string
    {
        $kb = self::maksKb();

        return $kb >= 1024 ? rtrim(rtrim(number_format($kb / 1024, 1, ',', ''), '0'), ',').' MB' : $kb.' KB';
    }

    /** Ukuran PNG favicon yang dibuat: ikon tab, Apple touch, dan ikon aplikasi (manifest). */
    public const UKURAN_IKON = [32, 180, 192, 512];

    /** Sisi terpanjang versi mini m-xxx.webp (thumbnail kartu & galeri). */
    public const SISI_MINI = 640;

    /**
     * Gambar publik (foto acara, karya, sampul blog, logo, QRIS, tanda tangan). @return string path publik /foto/unggahan/xxx.webp
     * $og = juga buat versi 1200×630 JPEG (o-xxx.jpg) untuk og:image (WhatsApp/Facebook/LinkedIn belum andal membaca WebP).
     * $mini = juga buat m-xxx.webp (sisi SISI_MINI) untuk thumbnail kartu.
     */
    public function simpan(UploadedFile $file, int $sisiMaks = 1600, bool $transparan = false, bool $og = false, bool $mini = false): string
    {
        $gambar = $this->baca($file);
        $nama = Str::lower(Str::random(24));
        $dir = $this->folder();
        $this->tulis($gambar, "{$dir}/{$nama}.webp", $sisiMaks, 82, $transparan);
        if ($og) {
            $this->tulisOg($gambar, "{$dir}/o-{$nama}.jpg");
        }
        if ($mini) {
            $this->tulis($gambar, "{$dir}/m-{$nama}.webp", self::SISI_MINI, 78, $transparan);
        }

        return "/foto/unggahan/{$nama}.webp";
    }

    /**
     * Buat ulang og:image (dan mini) dari WebP yang sudah tersimpan, mis. setelah cara pembuatan OG berubah.
     *
     * @return bool false bila path bukan hasil simpan() atau berkasnya tidak ada
     */
    public function buatUlangVarian(?string $pathPublik, bool $mini = true): bool
    {
        if (! $pathPublik || ! preg_match('#^/foto/unggahan/([a-z0-9]{24})\.webp$#', $pathPublik, $m)) {
            return false;
        }
        $berkas = public_path(ltrim($pathPublik, '/'));
        $info = is_file($berkas) ? @getimagesize($berkas) : false;
        if ($info === false || $info[2] !== IMAGETYPE_WEBP || $info[0] * $info[1] > self::MAKS_PIKSEL) {
            return false;
        }
        $gambar = @imagecreatefromwebp($berkas);
        if ($gambar === false) {
            return false;
        }
        imagesavealpha($gambar, true);
        $dir = $this->folder();
        $this->tulisOg($gambar, "{$dir}/o-{$m[1]}.jpg");
        if ($mini) {
            $this->tulis($gambar, "{$dir}/m-{$m[1]}.webp", self::SISI_MINI, 78, true);
        }

        return true;
    }

    /** Versi mini (m-xxx.webp) dari foto publik bila ada, selain itu foto aslinya. */
    public static function mini(?string $pathPublik): ?string
    {
        if ($pathPublik && preg_match('#^/foto/unggahan/([a-z0-9]{24})\.webp$#', $pathPublik, $m)
            && is_file(public_path("foto/unggahan/m-{$m[1]}.webp"))) {
            return "/foto/unggahan/m-{$m[1]}.webp";
        }

        return $pathPublik;
    }

    /** Lebar & tinggi berkas foto publik (untuk atribut width/height agar tata letak tidak melompat). @return array{0:int,1:int}|null */
    public static function ukuran(?string $pathPublik): ?array
    {
        if (! $pathPublik || ! str_starts_with($pathPublik, '/foto/unggahan/') || str_contains($pathPublik, '..')) {
            return null;
        }
        $info = @getimagesize(public_path(ltrim($pathPublik, '/')));

        return $info ? [$info[0], $info[1]] : null;
    }

    /**
     * Foto kegiatan: versi penuh (sisi 1600) + mini m-xxx.webp (sisi 480) untuk galeri, dari satu kali dekode.
     *
     * @return array{path: string, mini: string, lebar: int, tinggi: int} lebar/tinggi = ukuran versi mini
     */
    public function simpanDokumentasi(UploadedFile $file): array
    {
        $gambar = $this->baca($file);
        $nama = Str::lower(Str::random(24));
        $dir = $this->folder();
        $this->tulis($gambar, "{$dir}/{$nama}.webp", 1600, 82, false);
        $this->tulis($gambar, "{$dir}/m-{$nama}.webp", 480, 78, false);
        [$lebar, $tinggi] = getimagesize("{$dir}/m-{$nama}.webp") ?: [480, 360];

        return ['path' => "/foto/unggahan/{$nama}.webp", 'mini' => "/foto/unggahan/m-{$nama}.webp", 'lebar' => $lebar, 'tinggi' => $tinggi];
    }

    /** Gambar berbagi situs (og:image bawaan) 1200×630 JPEG, dipotong tengah. @return string /foto/unggahan/o-xxx.jpg */
    public function simpanOg(UploadedFile $file): string
    {
        $nama = Str::lower(Str::random(24));
        $this->tulisOg($this->baca($file), $this->folder()."/o-{$nama}.jpg");

        return "/foto/unggahan/o-{$nama}.jpg";
    }

    /** Favicon: PNG persegi (dipotong tengah, transparansi dipertahankan) di semua UKURAN_IKON. @return string path ukuran 512 */
    public function simpanIkon(UploadedFile $file): string
    {
        $gambar = $this->baca($file);
        $nama = Str::lower(Str::random(24));
        $w = imagesx($gambar);
        $h = imagesy($gambar);
        $sisi = min($w, $h);
        foreach (self::UKURAN_IKON as $ukuran) {
            $baru = imagecreatetruecolor($ukuran, $ukuran);
            imagealphablending($baru, false);
            imagesavealpha($baru, true);
            imagefill($baru, 0, 0, imagecolorallocatealpha($baru, 0, 0, 0, 127));
            imagecopyresampled($baru, $gambar, 0, 0, intdiv($w - $sisi, 2), intdiv($h - $sisi, 2), $ukuran, $ukuran, $sisi, $sisi);
            if (! imagepng($baru, $this->folder()."/i-{$nama}-{$ukuran}.png", 9)) {
                throw new RuntimeException('Gagal menulis ikon.');
            }
        }

        return "/foto/unggahan/i-{$nama}-512.png";
    }

    /** Path favicon ukuran lain dari path ukuran 512. */
    public static function ikon(string $path512, int $ukuran): string
    {
        return (string) preg_replace('/-512\.png$/', "-{$ukuran}.png", $path512);
    }

    /** Versi og:image (JPEG 1200×630) dari foto publik, jika ada. */
    public static function og(?string $pathPublik): ?string
    {
        if (! $pathPublik || ! preg_match('#^/foto/unggahan/([a-z0-9]{24})\.webp$#', $pathPublik, $m)) {
            return null;
        }
        $og = "/foto/unggahan/o-{$m[1]}.jpg";

        return is_file(public_path(ltrim($og, '/'))) ? $og : null;
    }

    private function folder(): string
    {
        $dir = public_path('foto/unggahan');
        if (! is_dir($dir) && ! mkdir($dir, 0755, true) && ! is_dir($dir)) {
            throw new RuntimeException('Folder unggahan tidak bisa dibuat.');
        }

        return $dir;
    }

    /** Bukti transfer: disimpan PRIVAT (storage/app/private/bukti), dibuka hanya lewat rute admin. @return string path relatif disk local */
    public function simpanBukti(UploadedFile $file): string
    {
        $gambar = $this->baca($file);
        $relatif = 'bukti/'.Str::lower(Str::random(32)).'.webp';
        $tujuan = Storage::disk('local')->path($relatif);
        if (! is_dir(dirname($tujuan))) {
            mkdir(dirname($tujuan), 0750, true);
        }
        $this->tulis($gambar, $tujuan, 1800, 85, false);

        return $relatif;
    }

    /** Hapus berkas fisik (beserta variannya) hanya jika nama persis hasil simpan()/simpanOg()/simpanIkon(). */
    public function hapus(?string $pathPublik): void
    {
        $daftar = match (true) {
            ! $pathPublik => [],
            (bool) preg_match('#^/foto/unggahan/([a-z0-9]{24})\.webp$#', $pathPublik, $m) => [$pathPublik, "/foto/unggahan/o-{$m[1]}.jpg", "/foto/unggahan/m-{$m[1]}.webp"],
            (bool) preg_match('#^/foto/unggahan/o-[a-z0-9]{24}\.jpg$#', $pathPublik) => [$pathPublik],
            (bool) preg_match('#^/foto/unggahan/i-[a-z0-9]{24}-512\.png$#', $pathPublik) => array_map(fn ($u) => self::ikon($pathPublik, $u), self::UKURAN_IKON),
            default => [],
        };
        foreach ($daftar as $p) {
            $berkas = public_path(ltrim($p, '/'));
            if (is_file($berkas)) {
                @unlink($berkas);
            }
        }
    }

    /** Baca & periksa gambar raster (JPG/PNG/WebP) dengan semua pengaman di atas. Dipakai juga oleh BerkasLomba. */
    public function bacaGambar(UploadedFile $file): \GdImage
    {
        return $this->baca($file);
    }

    /** Pratinjau WebP (sisi 1600, transparansi dipertahankan) ke path absolut $tujuan. Dipakai BerkasLomba. */
    public function tulisPratinjau(\GdImage $gambar, string $tujuan): void
    {
        $this->tulis($gambar, $tujuan, 1600, 85, true);
    }

    private function baca(UploadedFile $file): \GdImage
    {
        if (! $file->isValid()) {
            throw new RuntimeException('Berkas gagal diunggah. Coba lagi dengan berkas lebih kecil dari '.self::maksLabel().'.');
        }
        if (! function_exists('imagewebp')) {
            report(new RuntimeException('Ekstensi GD tanpa dukungan WebP.'));
            throw new RuntimeException('Server belum bisa memproses gambar. Hubungi pengurus.');
        }
        $isi = (string) file_get_contents($file->getRealPath());
        // Cek tipe & dimensi dari header SEBELUM memakai memori untuk mendekode
        $info = @getimagesizefromstring($isi);
        if ($info === false || ! in_array($info[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG, IMAGETYPE_WEBP], true)) {
            throw new RuntimeException('Berkas bukan gambar JPG/PNG/WebP yang valid.');
        }
        if ($info[0] < 1 || $info[1] < 1 || $info[0] > self::MAKS_SISI || $info[1] > self::MAKS_SISI || $info[0] * $info[1] > self::MAKS_PIKSEL) {
            throw new RuntimeException('Dimensi gambar terlalu besar (maks. 25 megapiksel, sisi terpanjang 12.000 piksel).');
        }
        $this->pastikanMemori($info[0] * $info[1]);

        $gambar = @imagecreatefromstring($isi);
        if ($gambar === false) {
            throw new RuntimeException('Gambar rusak, beranimasi, atau tidak bisa dibaca. Coba simpan ulang sebagai JPG.');
        }

        return $this->putarSesuaiExif($gambar, $info[2], $file);
    }

    /**
     * Dekode GD butuh ±5 byte per piksel. Jika memory_limit kurang, naikkan sementara (maks 512 MB);
     * jika tetap tidak cukup, tolak dengan pesan jelas daripada galat fatal 500.
     */
    private function pastikanMemori(int $piksel): void
    {
        $batas = self::keByte(ini_get('memory_limit'));
        if ($batas <= 0) {
            return; // tanpa batas
        }
        $perlu = memory_get_usage(true) + $piksel * 5 + 16 * 1024 * 1024;
        if ($perlu <= $batas) {
            return;
        }
        if ($perlu <= self::MAKS_MEMORI && @ini_set('memory_limit', (string) $perlu) !== false && self::keByte(ini_get('memory_limit')) >= $perlu) {
            return;
        }
        throw new RuntimeException('Gambar terlalu besar untuk diproses server. Perkecil ukurannya (misalnya screenshot atau kirim ulang lewat WhatsApp ke diri sendiri) lalu coba lagi.');
    }

    /**
     * og:image 1200×630 JPEG. Gambar lanskap (rasio ≥ 1,5) dipotong tengah (cover). Poster portrait/persegi TIDAK dipotong
     * (judul & tanggal poster biasanya di atas/bawah): poster utuh di tengah, di atas versi buram & gelap dirinya sendiri.
     */
    private function tulisOg(\GdImage $sumber, string $tujuan): void
    {
        $w = imagesx($sumber);
        $h = imagesy($sumber);
        if ($w / $h >= 1.5) {
            $baru = $this->potongTengah($sumber, 1200, 630);
        } else {
            $baru = $this->latarBuram($sumber, 1200, 630);
            $th = 630;
            $tw = max(1, (int) round($w * $th / $h));
            imagecopyresampled($baru, $sumber, intdiv(1200 - $tw, 2), 0, 0, 0, $tw, $th, $w, $h);
        }
        if (! imagejpeg($baru, $tujuan, 82)) {
            throw new RuntimeException('Gagal menulis gambar berbagi.');
        }
    }

    /** Potong tengah (cover) ke $lebar×$tinggi di atas latar gelap situs (transparansi jadi gelap). */
    private function potongTengah(\GdImage $sumber, int $lebar, int $tinggi): \GdImage
    {
        $w = imagesx($sumber);
        $h = imagesy($sumber);
        $skala = max($lebar / $w, $tinggi / $h);
        $sw = (int) min($w, ceil($lebar / $skala));
        $sh = (int) min($h, ceil($tinggi / $skala));
        $baru = imagecreatetruecolor($lebar, $tinggi);
        imagefill($baru, 0, 0, imagecolorallocate($baru, 5, 5, 16));
        imagecopyresampled($baru, $sumber, 0, 0, intdiv($w - $sw, 2), intdiv($h - $sh, 2), $lebar, $tinggi, $sw, $sh);

        return $baru;
    }

    /** Latar dari gambar itu sendiri: dipotong tengah sangat kecil lalu diperbesar (buram) dan digelapkan. */
    private function latarBuram(\GdImage $sumber, int $lebar, int $tinggi): \GdImage
    {
        $kecil = $this->potongTengah($sumber, 48, max(1, (int) round(48 * $tinggi / $lebar)));
        imagefilter($kecil, IMG_FILTER_GAUSSIAN_BLUR);
        $baru = imagecreatetruecolor($lebar, $tinggi);
        imagecopyresampled($baru, $kecil, 0, 0, 0, 0, $lebar, $tinggi, imagesx($kecil), imagesy($kecil));
        imagefilledrectangle($baru, 0, 0, $lebar - 1, $tinggi - 1, imagecolorallocatealpha($baru, 5, 5, 16, 45));

        return $baru;
    }

    private function tulis(\GdImage $sumber, string $tujuan, int $sisiMaks, int $mutu, bool $transparan): void
    {
        $w = imagesx($sumber);
        $h = imagesy($sumber);
        $skala = min(1, $sisiMaks / max($w, $h));
        $baru = imagecreatetruecolor(max(1, (int) round($w * $skala)), max(1, (int) round($h * $skala)));
        if ($transparan) {
            imagealphablending($baru, false);
            imagesavealpha($baru, true);
            imagefill($baru, 0, 0, imagecolorallocatealpha($baru, 0, 0, 0, 127));
        } else {
            imagefill($baru, 0, 0, imagecolorallocate($baru, 255, 255, 255));
        }
        imagecopyresampled($baru, $sumber, 0, 0, 0, 0, imagesx($baru), imagesy($baru), $w, $h);
        if (! imagewebp($baru, $tujuan, $mutu)) {
            throw new RuntimeException('Gagal menulis berkas gambar.');
        }
    }

    private function putarSesuaiExif(\GdImage $gambar, int $tipe, UploadedFile $file): \GdImage
    {
        if ($tipe !== IMAGETYPE_JPEG || ! function_exists('exif_read_data')) {
            return $gambar;
        }
        $exif = @exif_read_data($file->getRealPath());
        $sudut = match ($exif['Orientation'] ?? 1) {
            3 => 180, 6 => -90, 8 => 90, default => 0,
        };

        return $sudut ? (imagerotate($gambar, $sudut, 0) ?: $gambar) : $gambar;
    }

    /** "2M" → 2097152, "512K" → 524288, "-1" → -1. */
    public static function keByte(string|false $nilai): int
    {
        $nilai = trim((string) $nilai);
        if ($nilai === '' || $nilai === '-1') {
            return -1;
        }
        $angka = (int) $nilai;

        return match (strtolower(substr($nilai, -1))) {
            'g' => $angka * 1024 ** 3,
            'm' => $angka * 1024 ** 2,
            'k' => $angka * 1024,
            default => $angka,
        };
    }
}
