<?php

namespace Tests\Feature;

use App\Models\Artikel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BagikanArtikelTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    public function test_tulisan_terbit_punya_tombol_bagikan_dengan_tautan_kanonik(): void
    {
        $artikel = new Artikel(['judul' => 'Apa Itu LLM? Dijelaskan Sederhana', 'ringkasan' => str_repeat('Ringkasan tulisan tentang LLM untuk pemula. ', 2), 'isi' => str_repeat('Isi tulisan. ', 30)]);
        $artikel->forceFill(['user_id' => $this->anggota()->id, 'slug' => 'apa-itu-llm', 'status' => Artikel::TERBIT, 'terbit_at' => now()->subHour()])->save();
        $url = route('blog.show', 'apa-itu-llm');

        $res = $this->get('/blog/apa-itu-llm')->assertOk()->assertSee('Bagikan tulisan ini');
        $html = html_entity_decode($res->getContent());

        $this->assertStringContainsString('https://wa.me/?text='.rawurlencode('Apa Itu LLM? Dijelaskan Sederhana'), $html);
        $this->assertStringContainsString(rawurlencode("Baca selengkapnya:\n".$url), $html);
        $this->assertStringContainsString('https://t.me/share/url?url='.rawurlencode($url), $html);
        $res->assertSee('data-salin="'.$url.'"', false)->assertSee('data-bagikan="'.$url.'"', false);
    }
}
