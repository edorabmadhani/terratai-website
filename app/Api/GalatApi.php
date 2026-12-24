<?php

namespace App\Api;

use RuntimeException;

/** Galat yang aman ditampilkan ke pemanggil API/MCP. */
class GalatApi extends RuntimeException
{
    /** @param array<string, list<string>> $bidang */
    public function __construct(public string $kode, string $pesan, public int $status = 422, public array $bidang = [])
    {
        parent::__construct($pesan);
    }

    public function keArray(): array
    {
        return array_filter(['kode' => $this->kode, 'pesan' => $this->getMessage(), 'bidang' => $this->bidang ?: null]);
    }
}
