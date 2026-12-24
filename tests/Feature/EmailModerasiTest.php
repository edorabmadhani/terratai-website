<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\Karya;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Services\Moderasi\LayananModerasi;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/** Pemilik karya/penulis mendapat email saat kirimannya disetujui atau dikembalikan (oleh pengurus maupun moderasi otomatis). */
class EmailModerasiTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function karya(User $pemilik): Karya
    {
        $k = new Karya(['judul' => 'Chatbot Warung Kopi', 'ringkasan' => 'Chatbot WhatsApp yang menjawab menu dan harga.']);
        $k->forceFill(['user_id' => $pemilik->id, 'slug' => 'chatbot-warung-kopi', 'status' => Karya::MENUNGGU])->save();

        return $k;
    }

    private function artikel(User $penulis): Artikel
    {
        $a = new Artikel(['judul' => 'Belajar prompt untuk UMKM', 'ringkasan' => str_repeat('Ringkasan tulisan. ', 5), 'isi' => str_repeat('Isi tulisan yang cukup panjang. ', 10)]);
        $a->forceFill(['user_id' => $penulis->id, 'slug' => 'belajar-prompt-umkm', 'status' => Artikel::MENUNGGU])->save();

        return $a;
    }

    public function test_karya_disetujui_pengurus_mengirim_email_ke_pembuat(): void
    {
        Notification::fake();
        $pemilik = $this->anggota();
        $karya = $this->karya($pemilik);

        $this->actingAs($this->anggota(User::PENGURUS))->patch(route('admin.karya.setujui', $karya))->assertRedirect();

        Notification::assertSentTo($pemilik, Pemberitahuan::class, fn (Pemberitahuan $n, array $saluran) => $saluran === ['mail']
            && $n->subjek === 'Karyamu tayang: Chatbot Warung Kopi' && $n->tautan === $karya->url());
        Notification::assertCount(1);
    }

    public function test_tulisan_disetujui_pengurus_mengirim_email_ke_penulis(): void
    {
        Notification::fake();
        $penulis = $this->anggota();
        $artikel = $this->artikel($penulis);

        $this->actingAs($this->anggota(User::PENGURUS))->patch(route('admin.blog.setujui', $artikel))->assertRedirect();

        Notification::assertSentTo($penulis, Pemberitahuan::class, fn (Pemberitahuan $n) => $n->subjek === 'Tulisanmu terbit: Belajar prompt untuk UMKM'
            && $n->tautan === $artikel->url());
        $this->assertTrue($artikel->fresh()->sudahTerbit());
    }

    public function test_karya_dan_tulisan_dikembalikan_mengirim_email_dengan_catatan(): void
    {
        Notification::fake();
        $pemilik = $this->anggota();
        $karya = $this->karya($pemilik);
        $artikel = $this->artikel($pemilik);
        $pengurus = $this->anggota(User::PENGURUS);

        $this->actingAs($pengurus)->patch(route('admin.karya.tolak', $karya), ['catatan' => 'Tambahkan foto hasil karya.'])->assertRedirect();
        $this->actingAs($pengurus)->patch(route('admin.blog.tolak', $artikel), ['catatan' => 'Ringkasan perlu diperjelas.'])->assertRedirect();

        Notification::assertSentTo($pemilik, Pemberitahuan::class, fn (Pemberitahuan $n) => $n->subjek === 'Karyamu perlu diperbaiki: Chatbot Warung Kopi'
            && in_array('Catatan pengurus: Tambahkan foto hasil karya.', $n->baris, true) && $n->tautan === route('saya.karya.edit', $karya));
        Notification::assertSentTo($pemilik, Pemberitahuan::class, fn (Pemberitahuan $n) => $n->subjek === 'Tulisanmu perlu diperbaiki: Belajar prompt untuk UMKM'
            && $n->baris === ['Catatan pengurus: Ringkasan perlu diperjelas.'] && $n->tautan === route('saya.tulisan.edit', $artikel));
        Notification::assertCount(2);
    }

    public function test_persetujuan_moderasi_otomatis_juga_mengirim_email(): void
    {
        Notification::fake();
        $pemilik = $this->anggota();
        $karya = $this->karya($pemilik);

        app(LayananModerasi::class)->setujui($karya, otomatis: true);

        Notification::assertSentTo($pemilik, Pemberitahuan::class, fn (Pemberitahuan $n) => $n->subjek === 'Karyamu tayang: Chatbot Warung Kopi');
    }

    public function test_isi_email_berisi_sapaan_dan_tombol_ke_karya(): void
    {
        $pemilik = $this->anggota(atribut: ['nama' => 'Rina Kartika']);
        $karya = $this->karya($pemilik);
        $html = (string) (new Pemberitahuan('Karyamu tayang: '.$karya->judul, ['Karyamu sudah disetujui.'], $karya->url(), 'Lihat karya'))
            ->toMail($pemilik)->render();

        $this->assertStringContainsString('Halo Rina Kartika', $html);
        $this->assertStringContainsString('Lihat karya', $html);
        $this->assertStringContainsString($karya->url(), $html);
    }

    public function test_pengurus_menerbitkan_tulisan_sendiri_tanpa_email(): void
    {
        Notification::fake();
        $this->actingAs($this->anggota(User::PENGURUS))->post(route('admin.blog.store'), [
            'judul' => 'Rekap meetup November', 'ringkasan' => str_repeat('Ringkasan rekap. ', 5), 'isi' => str_repeat('Isi rekap meetup. ', 15), 'aksi' => 'terbit',
        ])->assertRedirect();

        Notification::assertNothingSent();
    }
}
