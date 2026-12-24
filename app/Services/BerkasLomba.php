<?php

namespace App\Services;

use App\Models\BerkasKiriman;
use App\Models\KirimanLomba;
use enshrined\svgSanitize\Sanitizer;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * SATU-SATUNYA jalur berkas karya lomba. Berbeda dari PemrosesFoto: berkas ASLI disimpan apa adanya (juri butuh kualitas
 * asli, PNG transparan tidak diubah), tapi:
 *  1. Isi diperiksa: MIME dari isi harus cocok dengan ekstensi; raster harus lolos pengaman PemrosesFoto; PDF diawali %PDF-;
 *     SVG disanitasi (skrip, atribut on*, referensi luar dibuang) dan yang disimpan versi bersih.
 *  2. Disk local (privat), nama acak. Tidak pernah ke public/.
 *  3. Disajikan hanya lewat rute ber-Gate dengan CSP sandbox + nosniff + no-store (lihat respons()).
 *  4. PDF: server TIDAK pernah mengurai PDF (StackCP web/cron tanpa pdftoppm; Ghostscript 9.54 rawan). Pratinjau halaman 1
 *     dibuat pdf.js di peramban pengunggah dan dikirim sebagai gambar; di sini hanya dicek & disimpan ulang lewat PemrosesFoto
 *     (gambar rusak/palsu = tanpa pratinjau, PDF tetap diterima). Dibaca utuh lewat responsBaca() (inline, tanpa sandbox,
 *     hanya bisa dibingkai situs ini).
 */
class BerkasLomba
{
    public const MAKS_KB = 10240;

    public const MAKS_BERKAS = 12;

    /** Ekstensi yang diterima per jenis berkas. */
    public const FORMAT = [
        'logo' => ['png', 'jpg', 'jpeg', 'svg'],
        'guideline' => ['pdf', 'png', 'jpg', 'jpeg'],
        'screenshot' => ['png', 'jpg', 'jpeg'],
        'lainnya' => ['png', 'jpg', 'jpeg', 'svg', 'pdf'],
    ];

    private const MIME = [
        'png' => ['image/png'],
        'jpg' => ['image/jpeg'],
        'jpeg' => ['image/jpeg'],
        'pdf' => ['application/pdf'],
        'svg' => ['image/svg+xml', 'text/xml', 'application/xml', 'text/plain', 'text/html'],
    ];

    /** CSP untuk berkas yang dibuka langsung: skrip apa pun (SVG/PDF/HTML terselubung) tidak bisa jalan. */
    public const CSP = "sandbox; default-src 'none'; img-src 'self' data:; style-src 'unsafe-inline'";

    public function __construct(private PemrosesFoto $foto) {}

    public static function maksKb(): int
    {
        $server = (int) floor(min(PemrosesFoto::keByte(ini_get('upload_max_filesize')), PemrosesFoto::keByte(ini_get('post_max_size')) - 512 * 1024) / 1024);

        return $server > 0 ? min(self::MAKS_KB, $server) : self::MAKS_KB;
    }

    public static function maksLabel(): string
    {
        $kb = self::maksKb();

        return $kb >= 1024 ? rtrim(rtrim(number_format($kb / 1024, 1, ',', ''), '0'), ',').' MB' : $kb.' KB';
    }

    /** Aturan validasi Laravel untuk satu berkas jenis $jenis. */
    public static function aturan(string $jenis): array
    {
        return ['required', 'file', 'max:'.self::maksKb(), 'extensions:'.implode(',', self::FORMAT[$jenis] ?? [])];
    }

    /** Label format untuk teks bantuan, mis. "PNG, JPG, JPEG, SVG". */
    public static function formatLabel(string $jenis): string
    {
        return strtoupper(implode(', ', self::FORMAT[$jenis] ?? []));
    }

    /** $pratinjauPeramban: gambar halaman 1 buatan pdf.js, hanya dipakai untuk PDF (PNG/JPG selalu dibuat server). */
    public function simpan(KirimanLomba $kiriman, UploadedFile $file, string $jenis, ?UploadedFile $pratinjauPeramban = null): BerkasKiriman
    {
        if (! isset(self::FORMAT[$jenis])) {
            $this->tolak('Jenis berkas tidak dikenal.');
        }
        if (! $file->isValid()) {
            $this->tolak('Berkas gagal diunggah. Coba lagi dengan berkas lebih kecil dari '.self::maksLabel().'.');
        }
        $ext = strtolower($file->getClientOriginalExtension());
        if (! in_array($ext, self::FORMAT[$jenis], true)) {
            $this->tolak(BerkasKiriman::JENIS[$jenis].' hanya boleh '.self::formatLabel($jenis).'.');
        }
        if ($file->getSize() > self::maksKb() * 1024) {
            $this->tolak('Ukuran berkas maksimal '.self::maksLabel().'.');
        }

        $mime = (string) (new \finfo(FILEINFO_MIME_TYPE))->file($file->getRealPath());
        if (! in_array($mime, self::MIME[$ext], true)) {
            $this->tolak('Isi berkas tidak cocok dengan formatnya (.'.$ext.'). Simpan ulang dari aplikasi desain lalu coba lagi.');
        }

        $isi = (string) file_get_contents($file->getRealPath());
        $gambar = null;
        if ($ext === 'pdf') {
            if (! str_starts_with($isi, '%PDF-')) {
                $this->tolak('Berkas PDF tidak valid.');
            }
            if ($pratinjauPeramban) {
                try {
                    $gambar = $this->foto->bacaGambar($pratinjauPeramban);
                } catch (Throwable) {
                    $gambar = null; // pratinjau hanya pelengkap: PDF tetap diterima
                }
            }
        } elseif ($ext === 'svg') {
            $isi = $this->bersihkanSvg($isi);
            $mime = 'image/svg+xml';
        } else {
            try {
                $gambar = $this->foto->bacaGambar($file);
            } catch (RuntimeException $e) {
                $this->tolak($e->getMessage());
            }
        }

        $disk = Storage::disk('local');
        $dasar = 'lomba/'.$kiriman->lomba_id.'/'.Str::lower(Str::random(32));
        $path = $dasar.'.'.$ext;
        $pratinjau = $gambar ? $dasar.'-p.webp' : null;
        $ditulis = [];

        try {
            // Disk local memakai 'throw' => false: put() gagal = false, bukan exception
            if (! $disk->put($path, $isi)) {
                throw new RuntimeException('Gagal menyimpan berkas. Coba unggah lagi.');
            }
            $ditulis[] = $path;
            if ($gambar) {
                $ditulis[] = $pratinjau;
                $this->foto->tulisPratinjau($gambar, $disk->path($pratinjau));
            }

            $berkas = BerkasKiriman::create([
                'kiriman_id' => $kiriman->id,
                'jenis' => $jenis,
                'path' => $path,
                'pratinjau' => $pratinjau,
                'nama_asli' => Str::limit(basename($file->getClientOriginalName()), 190, ''),
                'mime' => $mime,
                'ukuran' => strlen($isi),
                'sha256' => hash('sha256', $isi),
            ]);
        } catch (Throwable $e) {
            // Tulis berkas dulu, baris DB belakangan: kalau DB gagal (SQLite "disk I/O error" di NFS), jangan tinggalkan berkas yatim.
            $disk->delete($ditulis);
            throw $e;
        }

        return $berkas;
    }

    public function hapus(BerkasKiriman $berkas): void
    {
        Storage::disk('local')->delete(array_filter([$berkas->path, $berkas->pratinjau]));
        $berkas->delete();
    }

    /** Sajikan berkas (atau pratinjau webp untuk raster) dengan header terkunci. */
    public function respons(BerkasKiriman $berkas, bool $pratinjau = false, ?string $namaTampil = null): Response
    {
        $pakaiPratinjau = $pratinjau && $berkas->pratinjau;
        $path = $pakaiPratinjau ? $berkas->pratinjau : $berkas->path;
        $nama = $namaTampil ?? $berkas->nama_asli;
        if ($pakaiPratinjau) {
            $nama = pathinfo($nama, PATHINFO_FILENAME).'.webp';
        }

        return Storage::disk('local')->response($path, $nama, [
            'Content-Type' => $pakaiPratinjau ? 'image/webp' : $berkas->mime,
            'Content-Security-Policy' => self::CSP,
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
            // PDF selalu diunduh: penampil PDF peramban tidak jalan di bawah CSP sandbox
        ], ! $pakaiPratinjau && $berkas->ekstensi() === 'pdf' ? 'attachment' : 'inline');
    }

    /**
     * PDF utuh untuk dibaca di penampil PDF peramban (iframe di halaman panitia/juri atau tab baru). Tanpa CSP sandbox
     * (penampil PDF Chrome kosong di bawahnya), diganti default-src 'none' + hanya boleh dibingkai situs ini.
     */
    public function responsBaca(BerkasKiriman $berkas, ?string $namaTampil = null): Response
    {
        return Storage::disk('local')->response($berkas->path, $namaTampil ?? $berkas->nama_asli, [
            'Content-Type' => 'application/pdf',
            'Content-Security-Policy' => "default-src 'none'; frame-ancestors 'self'",
            'X-Content-Type-Options' => 'nosniff',
            'X-Frame-Options' => 'SAMEORIGIN',
            'Cache-Control' => 'private, no-store',
        ], 'inline');
    }

    private function bersihkanSvg(string $isi): string
    {
        $sanitizer = new Sanitizer;
        $sanitizer->removeRemoteReferences(true);
        $sanitizer->removeXMLTag(false);
        $bersih = $sanitizer->sanitize($isi);
        if (! is_string($bersih) || trim($bersih) === '' || ! str_contains($bersih, '<svg')) {
            $this->tolak('Berkas SVG tidak valid atau tidak bisa dibaca. Ekspor ulang dari aplikasi desain.');
        }

        return $bersih;
    }

    private function tolak(string $pesan): never
    {
        throw ValidationException::withMessages(['berkas' => $pesan]);
    }
}
