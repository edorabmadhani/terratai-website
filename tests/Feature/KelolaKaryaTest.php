<?php

namespace Tests\Feature;

use App\Models\Karya;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Ubah & hapus karya: oleh pemiliknya (ditinjau ulang) dan oleh pengurus (status tetap), dari panel maupun halaman karya. */
class KelolaKaryaTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function karyaTayang(User $pemilik): Karya
    {
        $k = new Karya(['judul' => 'Chatbot Warung Kopi', 'ringkasan' => 'Chatbot WhatsApp yang menjawab menu dan harga.', 'tautan' => 'https://contoh.test/demo']);
        $k->forceFill(['user_id' => $pemilik->id, 'slug' => 'chatbot-warung-kopi', 'status' => Karya::TAYANG, 'foto' => '/foto/unggahan/abcdefghijklmnopqrstuvwx.webp'])->save();

        return $k;
    }

    private function isian(array $timpa = []): array
    {
        return array_replace(['judul' => 'Chatbot Warung Kopi', 'ringkasan' => 'Chatbot WhatsApp yang menjawab menu, harga, dan jam buka.', 'tautan' => 'https://contoh.test/demo'], $timpa);
    }

    public function test_pengurus_mengubah_karya_tanpa_menurunkan_status_dan_foto_tetap(): void
    {
        $k = $this->karyaTayang($this->anggota());
        $pengurus = $this->anggota(User::PENGURUS);

        $this->actingAs($pengurus)->get(route('admin.karya.edit', $k))->assertOk()->assertSee('Chatbot Warung Kopi');
        $this->put(route('admin.karya.update', $k), $this->isian(['judul' => 'Chatbot Warung Kopi Banyumas']))
            ->assertRedirect(route('admin.karya.index', ['status' => Karya::TAYANG]))->assertSessionHasNoErrors();

        $k->refresh();
        $this->assertSame('Chatbot Warung Kopi Banyumas', $k->judul);
        $this->assertSame(Karya::TAYANG, $k->status, 'ubahan pengurus tidak memicu moderasi ulang');
        $this->assertSame('/foto/unggahan/abcdefghijklmnopqrstuvwx.webp', $k->foto, 'tanpa foto baru, foto lama tetap');
        $this->assertDatabaseHas('log_audit', ['aksi' => 'karya.ubah_pengurus']);
    }

    public function test_pemilik_mengubah_karya_masuk_moderasi_ulang(): void
    {
        $pemilik = $this->anggota();
        $k = $this->karyaTayang($pemilik);

        $this->actingAs($pemilik)->put(route('saya.karya.update', $k), $this->isian(['tautan' => 'bukan-url']))->assertSessionHasErrors(['tautan' => 'Tautan harus diawali https://']);
        $this->put(route('saya.karya.update', $k), $this->isian())->assertRedirect(route('saya.karya.index'));
        $this->assertSame(Karya::MENUNGGU, $k->fresh()->status);
    }

    public function test_anggota_lain_tidak_bisa_mengubah_atau_menghapus(): void
    {
        $k = $this->karyaTayang($this->anggota());
        $lain = $this->anggota();

        $this->actingAs($lain)->get(route('admin.karya.edit', $k))->assertForbidden();
        $this->put(route('admin.karya.update', $k), $this->isian(['judul' => 'Dibajak orang']))->assertForbidden();
        $this->get(route('saya.karya.edit', $k))->assertForbidden();
        $this->delete(route('saya.karya.destroy', $k))->assertForbidden();
        $this->assertSame('Chatbot Warung Kopi', $k->fresh()->judul);
    }

    public function test_halaman_karya_menampilkan_tombol_kelola_sesuai_hak(): void
    {
        $pemilik = $this->anggota();
        $k = $this->karyaTayang($pemilik);

        $this->get($k->url())->assertOk()->assertDontSee(route('saya.karya.edit', $k))->assertDontSee(route('admin.karya.edit', $k));
        $this->actingAs($this->anggota())->get($k->url())->assertDontSee('data-konfirmasi="Hapus karya', false);
        $this->actingAs($pemilik)->get($k->url())->assertSee(route('saya.karya.edit', $k))->assertSee(route('saya.karya.destroy', $k));
        $this->actingAs($this->anggota(User::PENGURUS))->get($k->url())->assertSee(route('admin.karya.edit', $k))->assertSee(route('admin.karya.destroy', $k));
    }

    public function test_pengurus_menghapus_dari_halaman_karya_kembali_ke_panel_bukan_404(): void
    {
        $k = $this->karyaTayang($this->anggota());

        $this->actingAs($this->anggota(User::PENGURUS))->from($k->url())->delete(route('admin.karya.destroy', $k))
            ->assertRedirect(route('admin.karya.index', ['status' => Karya::TAYANG]));
        $this->assertSame(0, Karya::count());
        $this->get($k->url())->assertNotFound();
    }
}
