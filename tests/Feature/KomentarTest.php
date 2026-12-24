<?php

namespace Tests\Feature;

use App\Models\Acara;
use App\Models\Artikel;
use App\Models\Karya;
use App\Models\Komentar;
use App\Models\LogAudit;
use App\Models\User;
use App\Support\Survei;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Komentar anggota di karya, blog, dan acara: siapa boleh menulis/menghapus, aturan isi, dan privasi. */
class KomentarTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    private function karya(User $pemilik, string $status = Karya::TAYANG): Karya
    {
        $k = new Karya(['judul' => 'Chatbot Warung Kopi', 'ringkasan' => 'Chatbot WhatsApp yang menjawab menu dan harga.']);
        $k->forceFill(['user_id' => $pemilik->id, 'slug' => 'chatbot-warung-kopi', 'status' => $status])->save();

        return $k;
    }

    private function artikel(User $penulis, string $status = Artikel::TERBIT, $terbit = null, string $slug = 'belajar-prompt-umkm'): Artikel
    {
        $a = new Artikel(['judul' => 'Belajar prompt untuk UMKM', 'ringkasan' => str_repeat('Ringkasan tulisan. ', 5), 'isi' => str_repeat('Isi tulisan yang cukup panjang. ', 10)]);
        $a->forceFill(['user_id' => $penulis->id, 'slug' => $slug, 'status' => $status, 'terbit_at' => $terbit ?? now()->subDay()])->save();

        return $a;
    }

    private function kirim(User $u, string $tipe, string $slug, string $isi)
    {
        return $this->actingAs($u)->post(route('saya.komentar.kirim', ['tipe' => $tipe, 'slug' => $slug]), ['isi' => $isi]);
    }

    public function test_anggota_berkomentar_di_karya_blog_dan_acara_lalu_tampil_publik(): void
    {
        $budi = $this->anggota(atribut: ['nama' => 'Budi Santoso']);
        $karya = $this->karya($this->anggota());
        $artikel = $this->artikel($this->anggota());
        $acara = $this->acara();

        $this->kirim($budi, 'karya', $karya->slug, 'Keren, pakai model apa?')->assertRedirect($karya->url().'#komentar');
        $this->kirim($budi, 'artikel', $artikel->slug, 'Terima kasih, sangat membantu.')->assertRedirect($artikel->url().'#komentar');
        $this->kirim($budi, 'acara', $acara->slug, 'Materinya bisa dibagikan?')->assertRedirect($acara->url().'#komentar');
        $this->assertSame(3, Komentar::count());

        auth()->logout();
        $this->get($karya->url())->assertOk()->assertSee('Keren, pakai model apa?')->assertSee($budi->namaPublik())->assertSee('Masuk sebagai anggota untuk ikut berkomentar');
        $this->get($artikel->url())->assertOk()->assertSee('Terima kasih, sangat membantu.');
        $this->get($acara->url())->assertOk()->assertSee('Materinya bisa dibagikan?');
    }

    public function test_tidak_bisa_berkomentar_di_konten_yang_belum_tampil(): void
    {
        $budi = $this->anggota();
        $karya = $this->karya($this->anggota(), Karya::MENUNGGU);
        $draf = $this->artikel($this->anggota(), Artikel::DRAF);
        $this->artikel($this->anggota(), Artikel::TERBIT, now()->addDay(), 'terjadwal');

        $this->kirim($budi, 'karya', $karya->slug, 'Halo')->assertNotFound();
        $this->kirim($budi, 'artikel', $draf->slug, 'Halo')->assertNotFound();
        $this->kirim($budi, 'artikel', 'terjadwal', 'Halo')->assertNotFound();
        $this->kirim($budi, 'pengguna', 'apa-saja', 'Halo')->assertNotFound();
        $this->assertSame(0, Komentar::count());
    }

    public function test_tamu_dan_profil_belum_lengkap_tidak_bisa_berkomentar(): void
    {
        $karya = $this->karya($this->anggota());
        $this->post(route('saya.komentar.kirim', ['tipe' => 'karya', 'slug' => $karya->slug]), ['isi' => 'Halo'])->assertRedirect(route('masuk'));

        $baru = User::factory()->create();
        $this->kirim($baru, 'karya', $karya->slug, 'Halo')->assertRedirect(route('saya.profil.awal'));
        $this->assertSame(0, Komentar::count());
    }

    public function test_isi_judi_atau_domain_terlarang_ditolak_dan_kosong_tidak_valid(): void
    {
        config(['moderasi.domain_terlarang' => ['situs-terlarang.test']]);
        $budi = $this->anggota();
        $karya = $this->karya($this->anggota());

        $this->kirim($budi, 'karya', $karya->slug, 'Main slot gacor hari ini, maxwin!')->assertSessionHasErrors('isi');
        $this->kirim($budi, 'karya', $karya->slug, 'Cek ini https://situs-terlarang.test/promo')->assertSessionHasErrors('isi');
        $this->kirim($budi, 'karya', $karya->slug, ' ')->assertSessionHasErrors('isi');
        $this->kirim($budi, 'karya', $karya->slug, str_repeat('a', Komentar::MAKS_KARAKTER + 1))->assertSessionHasErrors('isi');
        $this->assertSame(0, Komentar::count());
    }

    public function test_html_ditampilkan_sebagai_teks_dan_tautan_tidak_diklik(): void
    {
        $budi = $this->anggota();
        $karya = $this->karya($this->anggota());
        $this->kirim($budi, 'karya', $karya->slug, '<script>alert(1)</script> lihat https://contoh.test/repo');

        $this->get($karya->url())->assertOk()
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('href="https://contoh.test/repo"', false);
    }

    public function test_kirim_ganda_disimpan_sekali(): void
    {
        $budi = $this->anggota();
        $karya = $this->karya($this->anggota());
        $this->kirim($budi, 'karya', $karya->slug, 'Mantap!');
        $this->kirim($budi, 'karya', $karya->slug, 'Mantap!');

        $this->assertSame(1, Komentar::count());
    }

    public function test_hapus_oleh_penulis_dan_pengurus_tapi_tidak_oleh_anggota_lain(): void
    {
        $budi = $this->anggota();
        $karya = $this->karya($this->anggota());
        $this->kirim($budi, 'karya', $karya->slug, 'Komentar pertama');
        $this->kirim($budi, 'karya', $karya->slug, 'Komentar kedua');
        [$pertama, $kedua] = Komentar::oldest('id')->get()->all();

        $this->actingAs($this->anggota())->delete(route('saya.komentar.hapus', $pertama))->assertForbidden();
        $this->actingAs($budi)->delete(route('saya.komentar.hapus', $pertama))->assertRedirect($karya->url().'#komentar');
        $this->assertNull($pertama->fresh());
        $this->assertSame(0, LogAudit::where('aksi', 'komentar.hapus')->count(), 'hapus milik sendiri tidak perlu dicatat');

        $this->actingAs($this->anggota(User::PENGURUS))->delete(route('saya.komentar.hapus', $kedua))->assertRedirect();
        $this->assertNull($kedua->fresh());
        $this->assertSame(1, LogAudit::where('aksi', 'komentar.hapus')->count());
    }

    public function test_tombol_hapus_hanya_untuk_yang_berhak(): void
    {
        $budi = $this->anggota();
        $karya = $this->karya($this->anggota());
        $this->kirim($budi, 'karya', $karya->slug, 'Komentar Budi');
        $aksiHapus = route('saya.komentar.hapus', Komentar::first());

        $this->actingAs($budi)->get($karya->url())->assertSee($aksiHapus, false);
        $this->actingAs($this->anggota(User::PENGURUS))->get($karya->url())->assertSee($aksiHapus, false);
        $this->actingAs($this->anggota())->get($karya->url())->assertDontSee($aksiHapus, false);
    }

    public function test_komentar_akun_diblokir_disembunyikan_dan_akun_dihapus_ikut_terhapus(): void
    {
        $budi = $this->anggota(atribut: ['email' => 'budi@contoh.test']);
        $sari = $this->anggota();
        $karya = $this->karya($this->anggota());
        $this->kirim($budi, 'karya', $karya->slug, 'Dari Budi');
        $this->kirim($sari, 'karya', $karya->slug, 'Dari Sari');

        $sari->forceFill(['diblokir_at' => now()])->save();
        auth()->logout();
        $this->get($karya->url())->assertSee('Dari Budi')->assertDontSee('Dari Sari');

        $this->actingAs($budi)->delete(route('saya.hapus.proses'), ['konfirmasi' => 'budi@contoh.test'])->assertRedirect();
        $this->assertSame(0, Komentar::where('user_id', $budi->id)->count());
    }

    public function test_anak_di_bawah_18_tampil_dengan_nama_publik_tanpa_foto(): void
    {
        $anak = $this->anggota(atribut: ['nama' => 'Dimas Pratama Wijaya', 'rentang_usia' => Survei::DI_BAWAH_18, 'foto_url' => 'https://lh3.googleusercontent.com/foto-anak']);
        $karya = $this->karya($this->anggota());
        $this->kirim($anak, 'karya', $karya->slug, 'Aku juga mau coba');

        auth()->logout();
        $this->get($karya->url())->assertSee($anak->namaPublik())->assertDontSee('foto-anak');
    }

    public function test_komentar_dibatasi_lima_per_menit(): void
    {
        $budi = $this->anggota();
        $karya = $this->karya($this->anggota());
        foreach (range(1, 5) as $i) {
            $this->kirim($budi, 'karya', $karya->slug, "Komentar nomor {$i}")->assertRedirect();
        }
        $this->kirim($budi, 'karya', $karya->slug, 'Komentar nomor 6')->assertStatus(429);
    }

    public function test_acara_batal_tidak_menampilkan_bagian_komentar(): void
    {
        $acara = $this->acara(['status' => Acara::BATAL]);
        $this->get($acara->url())->assertOk()->assertDontSee('id="komentar"', false);
    }
}
