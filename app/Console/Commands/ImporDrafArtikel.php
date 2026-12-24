<?php

namespace App\Console\Commands;

use App\Models\Artikel;
use App\Models\User;
use App\Services\PemrosesFoto;
use App\Support\Audit;
use App\Support\Minat;
use App\Support\Slug;
use Illuminate\Console\Command;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Throwable;

/**
 * Impor tulisan blog sebagai DRAF dari folder berkas .md (kepala judul/ringkasan/kategori di antara "---").
 * Sampul opsional: gambar/<awalan nomor>.jpg|png|webp. Tulisan berjudul sama dilewati (aman diulang).
 */
class ImporDrafArtikel extends Command
{
    protected $signature = 'blog:impor-draf {folder : Folder berisi berkas .md} {--penulis= : Email akun penulis} {--uji : Periksa saja, tidak menyimpan}';

    protected $description = 'Impor tulisan blog sebagai draf (belum terbit) beserta gambar sampulnya';

    public function handle(PemrosesFoto $foto): int
    {
        $folder = rtrim((string) $this->argument('folder'), '/');
        $folder = is_dir($folder) ? $folder : base_path($folder);
        $penulis = User::where('email', strtolower((string) $this->option('penulis')))->first();
        if (! is_dir($folder) || ! $penulis) {
            $this->error(! is_dir($folder) ? 'Folder tidak ditemukan.' : 'Akun penulis tidak ditemukan. Isi --penulis=email yang sudah pernah masuk.');

            return self::FAILURE;
        }

        $dibuat = 0;
        $gagal = 0;
        foreach (glob($folder.'/*.md') ?: [] as $berkas) {
            $nama = basename($berkas);
            $data = $this->baca((string) file_get_contents($berkas));
            $v = Validator::make($data, [
                'judul' => ['required', 'string', 'min:10', 'max:140'],
                'ringkasan' => ['required', 'string', 'min:70', 'max:160'],
                'isi' => ['required', 'string', 'min:200', 'max:30000'],
                'kategori' => ['nullable', Rule::in(Minat::slug())],
            ]);
            if ($v->fails()) {
                $this->warn("{$nama}: ".implode(' ', $v->errors()->all()));
                $gagal++;

                continue;
            }
            if (Artikel::withTrashed()->where('judul', $data['judul'])->exists()) {
                $this->line("{$nama}: sudah ada, dilewati.");

                continue;
            }
            $sampul = $this->sampul($folder, $nama);
            if ($this->option('uji')) {
                $this->line("{$nama}: siap".($sampul ? ' (dengan sampul)' : ' (tanpa sampul)'));
                $dibuat++;

                continue;
            }

            try {
                $artikel = new Artikel([...$v->validated(), 'kategori' => $data['kategori'] ?: null]);
                $artikel->foto_sampul = $sampul
                    ? $foto->simpan(new UploadedFile($sampul, basename($sampul), (string) mime_content_type($sampul), null, true), og: true)
                    : null;
                $artikel->forceFill(['user_id' => $penulis->id, 'slug' => Slug::unik(Artikel::class, $data['judul']), 'status' => Artikel::DRAF])->save();
            } catch (Throwable $e) {
                report($e);
                $this->warn("{$nama}: gagal disimpan ({$e->getMessage()}).");
                $gagal++;

                continue;
            }
            $this->info("{$nama}: draf dibuat → /blog/{$artikel->slug} (terlihat setelah terbit)");
            $dibuat++;
        }

        if ($dibuat > 0 && ! $this->option('uji')) {
            Audit::catat('artikel.impor_draf', null, ['jumlah' => $dibuat, 'penulis_id' => $penulis->id, 'lewat' => 'cli']);
        }
        $this->info(($this->option('uji') ? 'Uji: ' : '')."{$dibuat} draf, {$gagal} gagal.");

        return $gagal > 0 ? self::FAILURE : self::SUCCESS;
    }

    /** @return array{judul: string, ringkasan: string, kategori: string, isi: string} */
    private function baca(string $teks): array
    {
        $teks = str_replace("\r\n", "\n", $teks);
        $kepala = [];
        if (preg_match('/^---\n(.*?)\n---\n(.*)$/s', $teks, $m)) {
            foreach (explode("\n", $m[1]) as $baris) {
                if (str_contains($baris, ':')) {
                    [$k, $nilai] = explode(':', $baris, 2);
                    $kepala[trim($k)] = trim(trim($nilai), '"');
                }
            }
            $teks = $m[2];
        }

        return [
            'judul' => $kepala['judul'] ?? '',
            'ringkasan' => $kepala['ringkasan'] ?? '',
            'kategori' => $kepala['kategori'] ?? '',
            'isi' => trim($teks),
        ];
    }

    private function sampul(string $folder, string $namaBerkas): ?string
    {
        $awalan = explode('-', pathinfo($namaBerkas, PATHINFO_FILENAME), 2)[0];
        foreach (['jpg', 'jpeg', 'png', 'webp'] as $ekstensi) {
            if (is_file($p = "{$folder}/gambar/{$awalan}.{$ekstensi}")) {
                return $p;
            }
        }

        return null;
    }
}
