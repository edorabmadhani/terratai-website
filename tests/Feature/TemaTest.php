<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tema: terang bawaan untuk semua orang, gelap hanya lewat cookie "tema" (tidak dienkripsi) bernilai sah. */
class TemaTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    public function test_tanpa_pilihan_selalu_terang(): void
    {
        $this->get(route('beranda'))->assertOk()
            ->assertDontSee('data-tema=', false)
            ->assertSee('<meta name="color-scheme" content="light">', false)
            ->assertSee('<meta name="theme-color" content="#ffffff"', false)
            ->assertSee('data-ganti-tema', false);
        $this->assertStringNotContainsString('prefers-color-scheme', file_get_contents(resource_path('css/app.css')));
    }

    public function test_pilihan_gelap_dipakai_di_situs_dan_panel(): void
    {
        $this->withUnencryptedCookie('tema', 'gelap')->get(route('beranda'))->assertOk()
            ->assertSee('data-tema="gelap"', false)
            ->assertSee('<meta name="color-scheme" content="dark">', false)
            ->assertSee('<meta name="theme-color" content="#050f26"', false);

        $this->actingAs($this->anggota(User::ADMIN))->withUnencryptedCookie('tema', 'gelap')
            ->get(route('admin.dasbor'))->assertOk()->assertSee('data-tema="gelap"', false)->assertSee('data-ganti-tema', false);
    }

    public function test_cookie_lama_terang_dan_nilai_tidak_sah_tetap_terang(): void
    {
        foreach (['terang', '"><script>'] as $nilai) {
            $this->withUnencryptedCookie('tema', $nilai)->get(route('beranda'))->assertOk()
                ->assertDontSee('data-tema="gelap"', false)->assertSee('<meta name="color-scheme" content="light">', false);
        }
    }
}
