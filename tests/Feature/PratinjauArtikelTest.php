<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Pratinjau tulisan blog sebelum terbit: dari form (tanpa menyimpan) dan dari tulisan tersimpan. */
class PratinjauArtikelTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function draf(User $penulis, string $status = Artikel::DRAF): Artikel
    {
        $a = new Artikel(['judul' => 'Draf tulisan prompt', 'ringkasan' => str_repeat('Ringkasan draf. ', 6), 'isi' => "## Subjudul draf\n\n".str_repeat('Isi draf yang cukup panjang. ', 10)]);
        $a->forceFill(['user_id' => $penulis->id, 'slug' => 'draf-tulisan-prompt', 'status' => $status, 'foto_sampul' => '/foto/unggahan/abcdefghijklmnopqrstuvwx.webp'])->save();

        return $a;
    }

    public function test_pratinjau_dari_form_merender_isi_tanpa_menyimpan(): void
    {
        $penulis = $this->anggota();

        $this->actingAs($penulis)->post(route('saya.tulisan.pratinjau-form'), [
            'judul' => 'Judul yang sedang diketik',
            'isi' => "## Bagian satu\n\nParagraf **tebal** belum lengkap.",
        ])->assertOk()
            ->assertSee('Judul yang sedang diketik')
            ->assertSee('<h2', false)
            ->assertSee('<strong>tebal</strong>', false)
            ->assertSee('Pratinjau')
            ->assertSee('noindex, nofollow', false)
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertDontSee('id="komentar"', false)
            ->assertDontSee('application/ld+json', false);

        $this->assertSame(0, Artikel::count(), 'pratinjau tidak boleh menyimpan');
    }

    public function test_pratinjau_dari_form_ubah_memakai_put_dan_tidak_mengubah_tulisan(): void
    {
        $penulis = $this->anggota();
        $artikel = $this->draf($penulis, Artikel::MENUNGGU);

        $this->actingAs($penulis)->put(route('saya.tulisan.pratinjau-form', ['dari' => $artikel->id]), [
            'judul' => 'Judul baru belum disimpan',
            'isi' => 'Isi baru.',
        ])->assertOk()->assertSee('Judul baru belum disimpan')->assertSee($artikel->foto_sampul);

        $artikel->refresh();
        $this->assertSame('Draf tulisan prompt', $artikel->judul);
        $this->assertSame(Artikel::MENUNGGU, $artikel->status);
    }

    public function test_pratinjau_tulisan_orang_lain_ditolak_kecuali_pengurus(): void
    {
        $artikel = $this->draf($this->anggota());
        $lain = $this->anggota();

        $this->actingAs($lain)->get(route('saya.tulisan.pratinjau', $artikel))->assertForbidden();
        $this->actingAs($lain)->post(route('saya.tulisan.pratinjau-form', ['dari' => $artikel->id]), ['judul' => 'x', 'isi' => 'y'])->assertForbidden();

        $this->actingAs($this->anggota(User::PENGURUS))->get(route('saya.tulisan.pratinjau', $artikel))
            ->assertOk()->assertSee('Draf tulisan prompt')->assertSee(route('admin.blog.edit', $artikel), false);
    }

    public function test_penulis_melihat_pratinjau_draf_tersimpan_dengan_tautan_ubah(): void
    {
        $penulis = $this->anggota();
        $artikel = $this->draf($penulis);

        $this->actingAs($penulis)->get(route('saya.tulisan.pratinjau', $artikel))
            ->assertOk()->assertSee('Pratinjau · Draf')->assertSee('Subjudul draf')
            ->assertSee(route('saya.tulisan.edit', $artikel), false)
            ->assertHeader('Cache-Control', 'no-store, private');

        $this->assertNull($artikel->fresh()->terbit_at, 'tanggal tampilan pratinjau tidak tersimpan');
        // Halaman publik tetap 404 sebelum terbit
        auth()->logout();
        $this->get($artikel->url())->assertNotFound();
    }

    public function test_tombol_dan_tautan_pratinjau_ada_di_form_dan_daftar(): void
    {
        $penulis = $this->anggota();
        $artikel = $this->draf($penulis);

        $this->actingAs($penulis)->get(route('saya.tulisan.create'))->assertSee(route('saya.tulisan.pratinjau-form'), false);
        $this->actingAs($penulis)->get(route('saya.tulisan.edit', $artikel))->assertSee(route('saya.tulisan.pratinjau-form', ['dari' => $artikel->id]), false);
        $this->actingAs($penulis)->get(route('saya.tulisan.index'))->assertSee(route('saya.tulisan.pratinjau', $artikel), false);

        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->get(route('admin.blog.index'))->assertSee(route('saya.tulisan.pratinjau', $artikel), false);
        $this->actingAs($pengurus)->get(route('admin.blog.edit', $artikel))->assertSee(route('saya.tulisan.pratinjau-form', ['dari' => $artikel->id]), false);
    }

    public function test_isi_pratinjau_tetap_aman_dari_html(): void
    {
        $this->actingAs($this->anggota())->post(route('saya.tulisan.pratinjau-form'), [
            'judul' => '<img src=x onerror=alert(1)>',
            'isi' => '<script>alert(1)</script>',
        ])->assertOk()->assertDontSee('<script>alert(1)</script>', false)->assertDontSee('<img src=x', false);
    }
}
