<?php

namespace Tests\Feature;

use App\Models\Pengaturan;
use App\Models\User;
use App\Support\Situs;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Tautan grup WhatsApp hanya untuk anggota (halaman publik = dipanen bot spam). */
class GrupWhatsappTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private const TAUTAN = 'https://chat.whatsapp.com/RahasiaGrupKomunitas123';

    protected function setUp(): void
    {
        parent::setUp();
        Pengaturan::updateOrCreate(['kunci' => 'wa_grup_url'], ['nilai' => self::TAUTAN]);
        Pengaturan::updateOrCreate(['kunci' => 'sembunyikan_dari_google'], ['nilai' => '0']);
        Situs::lupakanCache();
    }

    public function test_tautan_grup_tidak_pernah_muncul_di_halaman_publik(): void
    {
        $acara = $this->acara(['slug' => 'meetup']);
        foreach (['/', '/acara', '/acara/meetup', '/blog', '/karya', '/anggota', '/privasi', '/masuk', '/sertifikat', '/sitemap.xml', '/blog/feed.xml'] as $url) {
            $this->get($url)->assertDontSee('chat.whatsapp.com', false);
        }
        // Juga tidak untuk anggota yang sedang masuk saat membuka halaman publik
        $this->actingAs($this->anggota())->get('/')->assertDontSee('chat.whatsapp.com', false);
        $this->assertNotNull($acara);
    }

    public function test_tautan_grup_tampil_di_dasbor_anggota_aktif_saja(): void
    {
        $this->get('/saya')->assertRedirect(route('masuk'));
        $this->actingAs(User::factory()->create())->get('/saya')->assertRedirect(route('saya.profil.awal'));

        $res = $this->actingAs($this->anggota())->get('/saya');
        $res->assertOk()->assertSee(self::TAUTAN, false);
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));

        $diblokir = $this->anggota();
        $diblokir->forceFill(['diblokir_at' => now()])->save();
        $this->actingAs($diblokir)->get('/saya')->assertRedirect(route('masuk'));
    }

    public function test_kartu_grup_tidak_muncul_jika_tautan_belum_diisi(): void
    {
        Pengaturan::where('kunci', 'wa_grup_url')->update(['nilai' => '']);
        Situs::lupakanCache();

        $this->actingAs($this->anggota())->get('/saya')->assertOk()->assertDontSee('Grup WhatsApp komunitas');
    }
}
