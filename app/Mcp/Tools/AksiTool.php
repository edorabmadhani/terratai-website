<?php

namespace App\Mcp\Tools;

use App\Api\Aksi;
use App\Api\GalatApi;
use App\Api\Pelaksana;
use App\Http\Controllers\Api\PanelController;
use Illuminate\Contracts\JsonSchema\JsonSchema;
use Laravel\Mcp\Request;
use Laravel\Mcp\Response;
use Laravel\Mcp\Server\Tool;

/** Satu tool MCP per aksi katalog API (App\Api\Katalog). Logika sama persis dengan REST. */
class AksiTool extends Tool
{
    public function __construct(private Aksi $aksi)
    {
        $this->name = $aksi->nama;
        $this->title = $aksi->judul;
        $this->description = $aksi->keterangan
            .($aksi->jenis === 'baca' ? ' (hanya membaca)' : ' (mengubah data'.($aksi->merusak ? ', tidak bisa dibatalkan' : '').'; tercatat di log audit)');
    }

    public function schema(JsonSchema $schema): array
    {
        $hasil = [];
        foreach ($this->aksi->semuaParam() as $nama => [$tipe, $wajib, $keterangan, $pilihan]) {
            $bidang = match ($tipe) {
                'integer' => $schema->integer(),
                'boolean' => $schema->boolean(),
                'number' => $schema->number(),
                default => $schema->string(),
            };
            $bidang = $bidang->description($keterangan);
            if ($pilihan) {
                $bidang = $bidang->enum($pilihan);
            }
            $hasil[$nama] = $wajib ? $bidang->required() : $bidang;
        }

        return $hasil;
    }

    public function annotations(): array
    {
        return [
            'readOnlyHint' => $this->aksi->jenis === 'baca',
            'destructiveHint' => $this->aksi->merusak,
            'openWorldHint' => false,
        ];
    }

    public function handle(Request $request, Pelaksana $pelaksana): Response
    {
        try {
            $hasil = $pelaksana->jalankan($this->aksi->nama, $request->all(), PanelController::konteks(request()));
        } catch (GalatApi $e) {
            return Response::error(json_encode(['kode' => $e->kode, 'pesan' => $e->getMessage(), 'bidang' => $e->bidang ?: null], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        }

        return Response::json(array_filter(['pesan' => $hasil['pesan'], 'data' => $hasil['data']], fn ($v) => $v !== null));
    }
}
