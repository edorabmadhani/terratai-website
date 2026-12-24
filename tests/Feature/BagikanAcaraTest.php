<?php

namespace Tests\Feature;

use App\Models\Acara;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BagikanAcaraTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    public function test_halaman_acara_punya_tombol_bagikan_dengan_tautan_kanonik(): void
    {
        $acara = $this->acara(['slug' => 'meetup-prompt', 'judul' => 'Meetup Prompt & Agent', 'harga' => 0, 'format' => 'offline', 'lokasi' => 'Kopi Kenangan Unsoed']);
        $url = route('acara.show', 'meetup-prompt');

        $res = $this->get('/acara/meetup-prompt')->assertOk()->assertSee('Ajak teman ikut');
        $html = html_entity_decode($res->getContent());

        $this->assertStringContainsString('https://wa.me/?text='.rawurlencode('Meetup Prompt & Agent'), $html, 'pesan WA diawali judul acara');
        $this->assertStringContainsString(rawurlencode('Kopi Kenangan Unsoed'), $html, 'lokasi ikut di pesan');
        $this->assertStringContainsString(rawurlencode("Daftar di sini:\n".$url), $html, 'tautan acara di akhir pesan');
        foreach (['https://t.me/share/url?url=', 'https://www.facebook.com/sharer/sharer.php?u=', 'https://x.com/intent/post?text=', 'https://www.threads.net/intent/post?text='] as $awal) {
            $this->assertStringContainsString($awal, $html);
        }
        $res->assertSee('data-salin="'.$url.'"', false)->assertSee('data-bagikan="'.$url.'"', false)
            ->assertSee('rel="noopener nofollow"', false);
    }

    public function test_acara_online_tidak_membocorkan_tautan_online_lewat_pesan_bagikan(): void
    {
        $this->acara(['slug' => 'kelas-online', 'format' => 'online', 'tautan_online' => 'https://meet.google.com/rahasia-xyz']);

        $this->get('/acara/kelas-online')->assertOk()->assertDontSee('rahasia-xyz');
    }

    public function test_acara_dibatalkan_tidak_menampilkan_tombol_bagikan(): void
    {
        $this->acara(['slug' => 'batal-saja', 'status' => Acara::BATAL]);

        $this->get('/acara/batal-saja')->assertOk()->assertDontSee('Ajak teman ikut')->assertDontSee('wa.me/?text=', false);
    }
}
