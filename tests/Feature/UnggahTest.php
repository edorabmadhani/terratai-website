<?php

namespace Tests\Feature;

use App\Models\Acara;
use App\Models\Karya;
use App\Models\Pembayaran;
use App\Models\User;
use App\Models\Voting;
use App\Services\LayananPendaftaran;
use App\Services\PemrosesFoto;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Keamanan & keandalan unggah gambar (semua jalur lewat App\Services\PemrosesFoto). */
class UnggahTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Notification::fake();
    }

    protected function tearDown(): void
    {
        File::deleteDirectory(public_path('foto/unggahan'));
        parent::tearDown();
    }

    private function jpeg(int $w = 400, int $h = 300, string $ekor = '', string $nama = 'foto.jpg'): UploadedFile
    {
        $g = imagecreatetruecolor($w, $h);
        imagefill($g, 0, 0, imagecolorallocate($g, 40, 120, 220));
        ob_start();
        imagejpeg($g, null, 85);
        $isi = (string) ob_get_clean();
        $berkas = tempnam(sys_get_temp_dir(), 'uji').'.jpg';
        file_put_contents($berkas, $isi.$ekor);

        return new UploadedFile($berkas, $nama, 'image/jpeg', null, true);
    }

    private function kirimKarya(User $u, array $timpa = [])
    {
        return $this->actingAs($u)->post(route('saya.karya.store'), array_replace(['judul' => 'Karya Uji', 'ringkasan' => 'Ringkasan karya uji yang cukup panjang.'], $timpa));
    }

    public function test_polyglot_php_dinetralkan_dan_nama_berkas_acak(): void
    {
        $u = $this->anggota();
        $this->kirimKarya($u, ['foto' => $this->jpeg(ekor: '<?php system($_GET["c"]); ?>', nama: '../../shell.php.jpg')])->assertRedirect();

        $foto = Karya::firstOrFail()->foto;
        $this->assertMatchesRegularExpression('#^/foto/unggahan/[a-z0-9]{24}\.webp$#', $foto);
        $isi = file_get_contents(public_path(ltrim($foto, '/')));
        $this->assertStringNotContainsString('<?php', $isi);
        $this->assertStringStartsWith('RIFF', $isi, 'disimpan sebagai WebP hasil encode ulang');
    }

    public function test_metadata_exif_gps_dibuang(): void
    {
        $jpeg = $this->jpeg();
        $isi = file_get_contents($jpeg->getRealPath());
        // Sisipkan segmen APP1 Exif berisi penanda "GPS-RAHASIA" setelah SOI
        $exif = "Exif\0\0GPS-RAHASIA-LAT-7.42-LON-109.24";
        file_put_contents($jpeg->getRealPath(), substr($isi, 0, 2)."\xFF\xE1".pack('n', strlen($exif) + 2).$exif.substr($isi, 2));

        $this->kirimKarya($this->anggota(), ['foto' => $jpeg])->assertRedirect();
        $this->assertStringNotContainsString('GPS-RAHASIA', file_get_contents(public_path(ltrim(Karya::firstOrFail()->foto, '/'))));
    }

    public function test_berkas_bukan_gambar_svg_gif_dan_html_ditolak(): void
    {
        $u = $this->anggota();
        $palsu = [
            UploadedFile::fake()->createWithContent('foto.jpg', '<?php echo 1; ?>'),
            UploadedFile::fake()->createWithContent('gambar.svg', '<svg xmlns="http://www.w3.org/2000/svg"><script>alert(1)</script></svg>'),
            UploadedFile::fake()->createWithContent('halaman.html', '<html><script>alert(1)</script></html>'),
            UploadedFile::fake()->image('animasi.gif'),
            UploadedFile::fake()->create('dokumen.pdf', 10, 'application/pdf'),
        ];
        foreach ($palsu as $berkas) {
            $this->kirimKarya($u, ['foto' => $berkas])->assertSessionHasErrors('foto');
        }
        $this->assertSame(0, Karya::count());
        $this->assertDirectoryDoesNotExist(public_path('foto/unggahan'));
    }

    public function test_bom_dekompresi_ditolak_dengan_pesan_bukan_galat_server(): void
    {
        // PNG kecil (beberapa KB) dengan header 20.000 × 20.000 piksel
        $baris = str_repeat("\x00".str_repeat("\x00", 20000 * 3), 50);
        $potong = fn (string $t, string $d) => pack('N', strlen($d)).$t.$d.pack('N', crc32($t.$d));
        $png = "\x89PNG\r\n\x1a\n".$potong('IHDR', pack('NNCCCCC', 20000, 20000, 8, 2, 0, 0, 0)).$potong('IDAT', gzcompress($baris, 9)).$potong('IEND', '');
        $berkas = UploadedFile::fake()->createWithContent('bom.png', $png);

        $this->kirimKarya($this->anggota(), ['foto' => $berkas])->assertSessionHasErrors(['foto' => 'Dimensi gambar terlalu besar (maks. 25 megapiksel, sisi terpanjang 12.000 piksel).']);
        $this->assertSame(0, Karya::count());
    }

    public function test_berkas_terlalu_besar_ditolak_dengan_pesan_dalam_mb(): void
    {
        $besar = UploadedFile::fake()->image('besar.jpg')->size(PemrosesFoto::MAKS_KB + 100);

        $this->kirimKarya($this->anggota(), ['foto' => $besar])->assertSessionHasErrors(['foto' => 'Foto maksimal '.PemrosesFoto::maksLabel().'.']);
    }

    public function test_ubah_tanpa_foto_baru_tidak_menghapus_foto_lama(): void
    {
        $u = $this->anggota();
        $this->kirimKarya($u, ['foto' => $this->jpeg()]);
        $karya = Karya::firstOrFail();
        $lama = $karya->foto;

        // Form dikirim dengan input file kosong
        $this->actingAs($u)->put(route('saya.karya.update', $karya), ['judul' => 'Karya Uji Diubah', 'ringkasan' => 'Ringkasan karya uji yang cukup panjang.', 'foto' => null])->assertRedirect();

        $this->assertSame($lama, $karya->fresh()->foto);
        $this->assertFileExists(public_path(ltrim($lama, '/')));
    }

    public function test_ganti_foto_gagal_tidak_menghilangkan_foto_lama_dan_berhasil_menghapus_yang_lama(): void
    {
        $u = $this->anggota();
        $this->kirimKarya($u, ['foto' => $this->jpeg()]);
        $karya = Karya::firstOrFail();
        $lama = $karya->foto;
        $isian = ['judul' => 'Karya Uji', 'ringkasan' => 'Ringkasan karya uji yang cukup panjang.'];

        $this->actingAs($u)->put(route('saya.karya.update', $karya), $isian + ['foto' => UploadedFile::fake()->createWithContent('x.jpg', 'bukan gambar')])->assertSessionHasErrors('foto');
        $this->assertSame($lama, $karya->fresh()->foto);
        $this->assertFileExists(public_path(ltrim($lama, '/')));

        $this->actingAs($u)->put(route('saya.karya.update', $karya), $isian + ['foto' => $this->jpeg()])->assertRedirect();
        $this->assertNotSame($lama, $karya->fresh()->foto);
        $this->assertFileDoesNotExist(public_path(ltrim($lama, '/')), 'foto lama dibersihkan');
        $this->assertFileExists(public_path(ltrim($karya->fresh()->foto, '/')));
    }

    public function test_ubah_acara_tanpa_foto_baru_tidak_menghapus_foto_acara(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $acara = $this->acara()->fresh();
        $isian = $acara->only(['judul', 'ringkasan', 'format', 'lokasi', 'harga', 'batas_bayar_jam', 'status']) + [
            'mulai_at' => $acara->mulai_at->format('Y-m-d\TH:i'), 'selesai_at' => $acara->selesai_at->format('Y-m-d\TH:i'),
        ];
        $this->actingAs($pengurus)->put(route('admin.acara.update', $acara), $isian + ['foto' => $this->jpeg()])->assertSessionHasNoErrors();
        $foto = $acara->fresh()->foto;
        $this->assertNotNull($foto);

        $this->actingAs($pengurus)->put(route('admin.acara.update', $acara), $isian + ['foto' => null])->assertSessionHasNoErrors();
        $this->assertSame($foto, $acara->fresh()->foto);
    }

    public function test_bukti_transfer_privat_dan_disajikan_aman_hanya_ke_admin(): void
    {
        Storage::fake('local');
        $u = $this->anggota();
        app(LayananPendaftaran::class)->daftar(Acara::factory()->create(['harga' => 50000]), $u);
        $tagihan = Pembayaran::firstOrFail();

        $this->actingAs($u)->post(route('saya.tagihan.bukti', $tagihan), ['bukti' => $this->jpeg(ekor: '<script>alert(1)</script>')])->assertRedirect();
        $path = $tagihan->fresh()->bukti_berkas;
        $this->assertMatchesRegularExpression('#^bukti/[a-z0-9]{32}\.webp$#', $path);
        $this->assertStringNotContainsString('<script>', Storage::disk('local')->get($path));

        $res = $this->actingAs($this->anggota(User::ADMIN))->get(route('admin.pembayaran.bukti', $tagihan));
        $res->assertOk()->assertHeader('Content-Type', 'image/webp')->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('no-store', $res->headers->get('Cache-Control'));
        $this->actingAs($u)->get(route('admin.pembayaran.bukti', $tagihan))->assertForbidden();
        $this->get('/storage/'.$path)->assertNotFound();
    }

    public function test_batas_unggah_per_hari_dan_antrean_moderasi(): void
    {
        $u = $this->anggota();
        foreach (range(1, 5) as $i) {
            $this->kirimKarya($u, ['judul' => "Karya {$i}"])->assertRedirect(route('saya.karya.index'));
        }
        // Maksimal 5 karya menunggu moderasi
        $this->kirimKarya($u, ['judul' => 'Karya 6'])->assertSessionHasErrors('judul');
        $this->assertSame(5, Karya::count());
    }

    public function test_post_melebihi_batas_server_menampilkan_halaman_413_berbahasa_indonesia(): void
    {
        $this->actingAs($this->anggota())
            ->call('POST', route('saya.karya.store'), [], [], [], ['CONTENT_LENGTH' => 1024 ** 3, 'CONTENT_TYPE' => 'multipart/form-data'])
            ->assertStatus(413)->assertSee('Berkas terlalu besar');
    }

    /** @param array<string, mixed> $timpa */
    private function isianVoting(array $timpa = []): array
    {
        return array_replace([
            'judul' => 'Logo komunitas favorit', 'jenis' => 'satu', 'tampil_hasil' => 'langsung',
            'mulai_at' => now()->subHour()->format('Y-m-d\TH:i'), 'selesai_at' => now()->addDays(3)->format('Y-m-d\TH:i'), 'aksi' => 'terbit',
        ], $timpa);
    }

    private function berkasAda(?string $path): bool
    {
        return $path !== null && is_file(public_path(ltrim($path, '/')));
    }

    public function test_voting_gambar_sampul_dan_pilihan_bergambar(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->post(route('admin.voting.store'), $this->isianVoting([
            'gambar' => $this->jpeg(1200, 800),
            'opsi' => [
                ['label' => 'Logo A', 'gambar' => $this->jpeg(900, 900, '<?php system($_GET[1]); ?>')],
                ['label' => 'Logo B', 'gambar' => $this->jpeg()],
                ['label' => 'Tanpa gambar'],
                ['label' => ''], // baris kosong cadangan diabaikan
            ],
        ]))->assertSessionHasNoErrors();

        $v = Voting::with('opsi')->latest('id')->firstOrFail();
        $this->assertTrue($this->berkasAda($v->gambar));
        $this->assertSame(['Logo A', 'Logo B', 'Tanpa gambar'], $v->opsi->pluck('label')->all());
        $this->assertTrue($this->berkasAda($v->opsi[0]->gambar));
        $this->assertStringNotContainsString('<?php', file_get_contents(public_path(ltrim($v->opsi[0]->gambar, '/'))), 'payload hilang saat encode ulang');
        $this->assertNull($v->opsi[2]->gambar);
        $this->assertTrue($v->bergambar());

        $this->get(route('admin.voting.create'))->assertOk()->assertSee('data-opsi-templat', false)->assertSee('data-opsi-banyak', false);
        $this->get(route('admin.voting.edit', $v))->assertOk()->assertSee('name="opsi[0][id]" value="'.$v->opsi[0]->id.'"', false)->assertSee($v->opsi[1]->gambar);
        $this->actingAs($this->anggota())->get($v->url())->assertOk()->assertSee('pilihan-gambar', false)->assertSee($v->opsi[0]->gambar)->assertSee($v->gambar)
            ->assertSee('data-foto="Logo A"', false)->assertSee('aria-label="Gambar pilihan"', false)->assertSee('aria-label="Gambar voting"', false);
    }

    public function test_voting_gambar_ditolak_tanpa_meninggalkan_berkas_dan_pilihan_bergambar_wajib_bernama(): void
    {
        $this->actingAs($this->anggota(User::PENGURUS))->post(route('admin.voting.store'), $this->isianVoting([
            'opsi' => [['label' => 'Satu', 'gambar' => $this->jpeg()], ['label' => 'Dua', 'gambar' => UploadedFile::fake()->createWithContent('x.svg', '<svg><script>alert(1)</script></svg>')]],
        ]))->assertSessionHasErrors('opsi.1.gambar');
        $this->post(route('admin.voting.store'), $this->isianVoting([
            'opsi' => [['label' => 'Satu'], ['label' => '', 'gambar' => $this->jpeg()]],
        ]))->assertSessionHasErrors('opsi.1.label');

        $this->assertSame(0, Voting::count());
        $this->assertSame([], glob(public_path('foto/unggahan/*')) ?: []);
    }

    public function test_ubah_voting_gambar_lama_tetap_diganti_dihapus_dan_terkunci_setelah_ada_suara(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->post(route('admin.voting.store'), $this->isianVoting([
            'gambar' => $this->jpeg(),
            'opsi' => [['label' => 'A', 'gambar' => $this->jpeg()], ['label' => 'B', 'gambar' => $this->jpeg()], ['label' => 'C', 'gambar' => $this->jpeg()]],
        ]))->assertSessionHasNoErrors();
        $v = Voting::latest('id')->firstOrFail();
        [$a, $b, $c] = $v->opsi->all();
        $sampul = $v->gambar;

        // Tanpa berkas baru: A diganti nama (gambar tetap), B gambarnya dihapus, C dibuang, D baru; sampul dihapus
        $this->put(route('admin.voting.update', $v), $this->isianVoting([
            'hapus_gambar' => '1',
            'opsi' => [['id' => $a->id, 'label' => 'A baru'], ['id' => $b->id, 'label' => 'B', 'hapus_gambar' => '1'], ['label' => 'D', 'gambar' => $this->jpeg()]],
        ]))->assertSessionHasNoErrors();

        $v->refresh()->load('opsi');
        $this->assertNull($v->gambar);
        $this->assertFalse($this->berkasAda($sampul));
        $this->assertSame(['A baru', 'B', 'D'], $v->opsi->pluck('label')->all());
        $this->assertSame($a->id, $v->opsi[0]->id);
        $this->assertSame($a->gambar, $v->opsi[0]->gambar);
        $this->assertTrue($this->berkasAda($a->gambar));
        $this->assertNull($v->opsi[1]->gambar);
        $this->assertFalse($this->berkasAda($b->gambar));
        $this->assertFalse($this->berkasAda($c->gambar), 'gambar pilihan yang dibuang ikut dihapus');
        $this->assertTrue($this->berkasAda($v->opsi[2]->gambar));

        // Masukan teks (API): pilihan dicocokkan lewat label, gambarnya tidak hilang
        $this->put(route('admin.voting.update', $v), $this->isianVoting(['opsi' => "D\nA baru\nB"]))->assertSessionHasNoErrors();
        $this->assertSame([$v->opsi[2]->gambar, $a->gambar, null], $v->opsi()->pluck('gambar')->all());

        // Setelah ada suara: gambar pilihan terkunci, sampul tetap boleh diganti
        $this->actingAs($this->anggota())->post(route('saya.voting.pilih', $v->slug), ['opsi' => [$v->opsi[0]->id]])->assertSessionHasNoErrors();
        $this->actingAs($pengurus)->put(route('admin.voting.update', $v), $this->isianVoting(['opsi' => [['id' => $a->id, 'label' => 'A baru', 'gambar' => $this->jpeg()]]]))
            ->assertSessionHasErrors('opsi.0.gambar');
        $this->put(route('admin.voting.update', $v), $this->isianVoting(['gambar' => $this->jpeg()]))->assertSessionHasNoErrors();
        $this->assertTrue($this->berkasAda($v->fresh()->gambar));
        $this->assertSame($a->gambar, $v->opsi()->whereKey($a->id)->value('gambar'));

        // Hapus voting: semua berkas gambarnya ikut dihapus
        $semua = [$v->fresh()->gambar, ...$v->opsi()->pluck('gambar')->filter()->all()];
        $this->delete(route('admin.voting.destroy', $v))->assertRedirect();
        foreach ($semua as $p) {
            $this->assertFalse($this->berkasAda($p));
        }
    }

    /** Poster tegak 1080×1350: pita merah di atas (judul) dan biru di bawah (tanggal), tengah abu-abu. */
    private function poster(): UploadedFile
    {
        $g = imagecreatetruecolor(1080, 1350);
        imagefill($g, 0, 0, imagecolorallocate($g, 200, 200, 200));
        imagefilledrectangle($g, 0, 0, 1079, 200, imagecolorallocate($g, 220, 30, 30));
        imagefilledrectangle($g, 0, 1150, 1079, 1349, imagecolorallocate($g, 30, 60, 220));
        $berkas = tempnam(sys_get_temp_dir(), 'uji').'.jpg';
        imagejpeg($g, $berkas, 90);

        return new UploadedFile($berkas, 'poster.jpg', 'image/jpeg', null, true);
    }

    /** @return array<string, mixed> */
    private function isianAcara(array $timpa = []): array
    {
        return array_replace([
            'judul' => 'Meetup Poster', 'ringkasan' => 'Uji poster tegak di halaman acara, kartu, dan gambar berbagi.',
            'mulai_at' => now()->addWeek()->format('Y-m-d\TH:i'), 'selesai_at' => now()->addWeek()->addHours(2)->format('Y-m-d\TH:i'),
            'format' => 'offline', 'lokasi' => 'Purwokerto', 'harga' => 0, 'batas_bayar_jam' => 24, 'status' => 'terbit',
        ], $timpa);
    }

    public function test_poster_acara_tegak_tampil_utuh_di_halaman_kartu_dan_gambar_berbagi(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->post(route('admin.acara.store'), $this->isianAcara(['foto' => $this->poster()]))->assertSessionHasNoErrors();
        $acara = Acara::where('judul', 'Meetup Poster')->sole();
        $og = PemrosesFoto::og($acara->foto);
        $mini = PemrosesFoto::mini($acara->foto);
        $this->assertTrue($this->berkasAda($acara->foto));
        $this->assertNotSame($acara->foto, $mini, 'thumbnail kartu dibuat');
        $this->assertSame([PemrosesFoto::SISI_MINI * 1080 / 1350, PemrosesFoto::SISI_MINI], array_map('intval', PemrosesFoto::ukuran($mini)));

        // og:image 1200×630: poster utuh, jadi pita merah (judul) tetap ada di tengah atas
        $g = imagecreatefromjpeg(public_path(ltrim($og, '/')));
        $this->assertSame([1200, 630], [imagesx($g), imagesy($g)]);
        $atas = imagecolorsforindex($g, imagecolorat($g, 600, 10));
        $this->assertGreaterThan(180, $atas['red']);
        $this->assertLessThan(80, $atas['green']);

        $this->get($acara->url())->assertOk()->assertSee('data-galeri', false)->assertSee('width="1080" height="1350"', false)
            ->assertDontSee('aspect-video w-full rounded-2xl border border-white/10 object-cover', false);
        $this->get(route('acara.index'))->assertOk()->assertSee($mini, false);
    }

    public function test_hapus_dan_ganti_poster_acara_membersihkan_berkas_setelah_tersimpan(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->post(route('admin.acara.store'), $this->isianAcara(['foto' => $this->poster()]))->assertSessionHasNoErrors();
        $acara = Acara::where('judul', 'Meetup Poster')->sole();
        $lama = [$acara->foto, PemrosesFoto::og($acara->foto), PemrosesFoto::mini($acara->foto)];

        // Validasi gagal: foto lama tetap ada dan form mengingatkan memilih ulang foto
        $this->from(route('admin.acara.edit', $acara))->followingRedirects()
            ->put(route('admin.acara.update', $acara), $this->isianAcara(['foto' => $this->jpeg(), 'judul' => '']))
            ->assertOk()->assertSee('pilih ulang sebelum menyimpan');
        $this->assertSame($lama[0], $acara->fresh()->foto);
        $this->assertTrue($this->berkasAda($lama[0]));

        // Ganti: berkas lama (asli, og, mini) terhapus setelah data tersimpan
        $this->put(route('admin.acara.update', $acara), $this->isianAcara(['foto' => $this->jpeg()]))->assertSessionHasNoErrors();
        $baru = $acara->fresh()->foto;
        $this->assertNotSame($lama[0], $baru);
        foreach ($lama as $p) {
            $this->assertFalse($this->berkasAda($p));
        }

        // Hapus poster
        $this->put(route('admin.acara.update', $acara), $this->isianAcara(['hapus_foto' => '1']))->assertSessionHasNoErrors();
        $this->assertNull($acara->fresh()->foto);
        $this->assertFalse($this->berkasAda($baru));
    }

    public function test_perintah_buat_ulang_foto_acara_membuat_og_dan_thumbnail(): void
    {
        $pengurus = $this->anggota(User::PENGURUS);
        $this->actingAs($pengurus)->post(route('admin.acara.store'), $this->isianAcara(['foto' => $this->poster()]))->assertSessionHasNoErrors();
        $acara = Acara::where('judul', 'Meetup Poster')->sole();
        $mini = PemrosesFoto::mini($acara->foto);
        unlink(public_path(ltrim($mini, '/')));
        unlink(public_path(ltrim(PemrosesFoto::og($acara->foto), '/')));
        $this->assertSame($acara->foto, PemrosesFoto::mini($acara->foto), 'tanpa mini: kartu memakai foto asli');

        $this->artisan('acara:buat-ulang-foto')->expectsOutputToContain('1 poster diperbarui')->assertSuccessful();
        $this->assertSame($mini, PemrosesFoto::mini($acara->foto));
        $this->assertNotNull(PemrosesFoto::og($acara->foto));
    }
}
