<?php

namespace Tests\Feature;

use App\Models\Artikel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SampulBawaanTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function tulisan(string $slug, ?string $foto): void
    {
        $artikel = new Artikel(['judul' => 'Tulisan '.$slug, 'ringkasan' => str_repeat('Ringkasan tulisan. ', 4), 'isi' => str_repeat('Isi tulisan. ', 30)]);
        $artikel->forceFill(['user_id' => $this->anggota()->id, 'slug' => $slug, 'status' => Artikel::TERBIT, 'terbit_at' => now()->subHour(), 'foto_sampul' => $foto])->save();
    }

    public function test_tulisan_tanpa_foto_memakai_logo_terratai(): void
    {
        $this->tulisan('tanpa-foto', null);

        foreach (['/blog', '/blog/tanpa-foto'] as $alamat) {
            $this->get($alamat)->assertOk()->assertSee('class="lambang-warna size-20"', false);
        }
    }

    public function test_tulisan_berfoto_tetap_memakai_fotonya(): void
    {
        $this->tulisan('ada-foto', '/foto/unggahan/uji.webp');

        foreach (['/blog', '/blog/ada-foto'] as $alamat) {
            $this->get($alamat)->assertOk()->assertSee('/foto/unggahan/uji.webp', false)->assertDontSee('lambang-warna size-20', false);
        }
    }
}
