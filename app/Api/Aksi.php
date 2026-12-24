<?php

namespace App\Api;

use Closure;

/**
 * Satu aksi API/MCP. Aksi "baca" dijalankan oleh $baca(array $p, Konteks $k): array.
 * Aksi "ubah" memanggil controller panel yang sama ($controller = [kelas, metode]) agar validasi, layanan, dan audit identik.
 *
 * $param: nama => [tipe (string|integer|boolean|number), wajib (bool), keterangan, pilihan (list|null)]
 * $model: nama param id => [kelas model, nama argumen controller]
 * $isiAwal: fn(array $p, array $model): array — melengkapi input dari data tersimpan (ubah sebagian)
 * $hasil: fn(array $model, ?string $idBaru, Konteks $k): array — data yang dikembalikan setelah aksi ubah berhasil
 * $skalar: nama param => nama argumen controller (nilai biasa, bukan model)
 */
final class Aksi
{
    public function __construct(
        public string $nama,
        public string $judul,
        public string $keterangan,
        public string $jenis,
        public string $gate,
        public ?string $izin = null,
        public array $param = [],
        public ?Closure $baca = null,
        public ?array $controller = null,
        public array $model = [],
        public ?Closure $isiAwal = null,
        public ?Closure $hasil = null,
        public bool $wajibAlasan = false,
        public bool $merusak = false,
        public array $skalar = [],
    ) {}

    public function izinDibutuhkan(): string
    {
        return $this->jenis === 'baca' ? Izin::BACA : (string) $this->izin;
    }

    /** Parameter lengkap, termasuk "alasan" untuk aksi uang/peran. */
    public function semuaParam(): array
    {
        return $this->wajibAlasan
            ? $this->param + ['alasan_api' => ['string', true, 'Alasan tindakan ini (dicatat di log audit, 5–300 karakter).', null]]
            : $this->param;
    }

    public function keDaftar(): array
    {
        return [
            'nama' => $this->nama,
            'judul' => $this->judul,
            'keterangan' => $this->keterangan,
            'jenis' => $this->jenis,
            'izin' => $this->izinDibutuhkan(),
            'metode' => $this->jenis === 'baca' ? 'GET' : 'POST',
            'param' => collect($this->semuaParam())->map(fn ($p, $nama) => array_filter([
                'nama' => $nama, 'tipe' => $p[0], 'wajib' => $p[1], 'keterangan' => $p[2], 'pilihan' => $p[3] ?? null,
            ], fn ($v) => $v !== null))->values()->all(),
        ];
    }
}
