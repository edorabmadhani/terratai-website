<?php

use App\Http\Controllers\AcaraController;
use App\Http\Controllers\Admin;
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ChapterController;
use App\Http\Controllers\DokumenApiController;
use App\Http\Controllers\GeoController;
use App\Http\Controllers\HalamanController;
use App\Http\Controllers\JuriLombaController;
use App\Http\Controllers\KaryaController;
use App\Http\Controllers\KemitraanController;
use App\Http\Controllers\LombaController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\OAuthController;
use App\Http\Controllers\PengurusController;
use App\Http\Controllers\PratinjauArtikelController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\Saya;
use App\Http\Controllers\SebaranController;
use App\Http\Controllers\SertifikatController;
use App\Http\Controllers\SiaranController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\UseCaseController;
use App\Http\Controllers\WilayahController;
use App\Models\Komentar;
use App\Support\PetaSitus;
use App\Support\UseCase;
use Illuminate\Support\Facades\Route;

// Tidak ada closure di sini (agar `route:cache` bisa dipakai). Hak akses lewat Gate (`can:`).
$slug = '[a-z0-9\-]+';

// ---------- docs.<domain>: dokumentasi API (noindex, tanpa sesi). Harus paling atas; alamat lain di subdomain ini dialihkan AlamatResmi ----------
Route::domain(config('app.docs_host'))->withoutMiddleware('web')->group(function () {
    Route::get('/', [DokumenApiController::class, 'tampil'])->name('docs');
    Route::get('/robots.txt', [DokumenApiController::class, 'robots'])->name('docs.robots');
});

// ---------- Publik ----------
Route::get('/', BerandaController::class)->name('beranda');
Route::get('/acara', [AcaraController::class, 'index'])->name('acara.index');
Route::get('/acara/{slug}', [AcaraController::class, 'show'])->where('slug', $slug)->name('acara.show');
Route::get('/blog', [BlogController::class, 'index'])->name('blog.index');
Route::get('/blog/feed.xml', [BlogController::class, 'feed'])->name('blog.feed');
Route::get('/blog/{slug}', [BlogController::class, 'show'])->where('slug', $slug)->name('blog.show');
Route::get('/karya', [KaryaController::class, 'index'])->name('karya.index');
Route::get('/karya/{slug}', [KaryaController::class, 'show'])->where('slug', $slug)->name('karya.show');
Route::get('/anggota', [AnggotaController::class, 'index'])->name('anggota.index');
Route::get('/pengurus', PengurusController::class)->name('pengurus');
Route::get('/anggota/{username}', [AnggotaController::class, 'show'])->where('username', $slug)->name('anggota.show');
Route::get('/sertifikat', [SertifikatController::class, 'cari'])->name('sertifikat.cari');
Route::get('/sertifikat/{kode}', [SertifikatController::class, 'verifikasi'])->where('kode', '[A-Za-z0-9]{6,16}')->middleware('throttle:verifikasi')->name('sertifikat.verifikasi');
Route::get('/tentang', [HalamanController::class, 'tentang'])->name('tentang');
Route::get('/privasi', [HalamanController::class, 'privasi'])->name('privasi');
Route::get('/program', [ProgramController::class, 'index'])->name('program.index');
Route::get('/program/{slug}', [ProgramController::class, 'show'])->where('slug', $slug)->name('program.show');
Route::get('/chapter', [ChapterController::class, 'index'])->name('chapter');
Route::post('/chapter', [ChapterController::class, 'ajukan'])->middleware(['auth', 'akun.aktif', 'profil.lengkap', 'throttle:aksi'])->name('chapter.ajukan');
Route::get('/use-case/{jenis}', UseCaseController::class)->whereIn('jenis', UseCase::JENIS)->name('use-case');
Route::get('/kemitraan', [KemitraanController::class, 'form'])->name('kemitraan');
Route::post('/kemitraan', [KemitraanController::class, 'kirim'])->middleware('throttle:kemitraan')->name('kemitraan.kirim');
Route::get('/sitemap.xml', [SitemapController::class, 'sitemap'])->middleware('throttle:60,1')->name('sitemap');
Route::get('/sitemap-{jenis}.xml', [SitemapController::class, 'bagian'])->whereIn('jenis', PetaSitus::BAGIAN)->middleware('throttle:60,1')->name('sitemap.bagian');
Route::get('/{kunci}.txt', [SitemapController::class, 'kunciIndexNow'])->where('kunci', '[a-f0-9]{32}')->name('indexnow.kunci');
Route::get('/robots.txt', [SitemapController::class, 'robots'])->name('robots');
Route::get('/llms.txt', [GeoController::class, 'llms'])->middleware('throttle:60,1')->name('llms');
Route::get('/sebaran.json', [SebaranController::class, 'publik'])->middleware('throttle:60,1')->name('sebaran');
Route::get('/wilayah/cari.json', [WilayahController::class, 'cari'])->middleware('throttle:60,1')->name('wilayah.cari');
Route::get('/wilayah/{induk}.json', [WilayahController::class, 'anak'])->where('induk', '\d{2}(\.\d{2})?')->middleware('throttle:120,1')->name('wilayah.anak');
Route::get('/siaran/berhenti/{user}', [SiaranController::class, 'tampil'])->middleware(['signed', 'throttle:30,1'])->name('siaran.berhenti');
Route::post('/siaran/berhenti/{user}', [SiaranController::class, 'berhenti'])->middleware(['signed', 'throttle:30,1'])->name('siaran.berhenti.simpan');
Route::get('/site.webmanifest', [GeoController::class, 'manifest'])->name('manifest');
Route::get('/aturan-spekulasi.json', [GeoController::class, 'spekulasi'])->name('spekulasi');

// ---------- Masuk (Google saja) ----------
Route::redirect('/gabung', '/masuk')->name('gabung');
Route::middleware('guest')->group(function () {
    Route::get('/masuk', [MasukController::class, 'form'])->name('masuk');
    Route::get('/masuk/google', [MasukController::class, 'google'])->name('masuk.google');
    Route::get('/masuk/google/callback', [MasukController::class, 'callback'])->middleware('throttle:masuk')->name('masuk.google.callback');
    // Tautan sekali pakai dari `php artisan masuk:tautan` (pengembangan / darurat; butuh akses server)
    Route::get('/masuk/tautan/{user}', [MasukController::class, 'tautan'])->middleware(['signed', 'throttle:masuk'])->name('masuk.tautan');
});
Route::post('/keluar', [MasukController::class, 'keluar'])->middleware('auth')->name('keluar');

// ---------- Lomba (pengumpulan karya tertutup) ----------
Route::get('/lomba/{lomba}', [LombaController::class, 'show'])->name('lomba.show');
Route::middleware(['auth', 'akun.aktif', 'profil.lengkap', 'header.admin'])->prefix('lomba/{lomba}')->name('lomba.')->group(function () {
    Route::get('/kiriman', [LombaController::class, 'kiriman'])->name('kiriman');
    Route::put('/kiriman', [LombaController::class, 'simpan'])->middleware('throttle:aksi')->name('kiriman.simpan');
    Route::post('/berkas', [LombaController::class, 'unggah'])->middleware('throttle:unggah-lomba')->name('berkas.unggah');
    Route::delete('/berkas/{berkas}', [LombaController::class, 'hapus'])->whereNumber('berkas')->name('berkas.hapus');
});
// Juri: tanpa profil.lengkap (juri bisa saja bukan anggota); hak lewat Gate nilai-lomba
Route::middleware(['auth', 'akun.aktif', 'header.admin', 'can:nilai-lomba,lomba'])->prefix('lomba/{lomba}/juri')->name('lomba.juri.')->group(function () {
    Route::get('/', [JuriLombaController::class, 'index'])->name('index');
    Route::get('/{nomor}', [JuriLombaController::class, 'nilai'])->whereNumber('nomor')->name('nilai');
    Route::post('/{nomor}', [JuriLombaController::class, 'simpan'])->whereNumber('nomor')->middleware('throttle:unggah-lomba')->name('simpan');
});
// Tanpa profil.lengkap: juri bisa saja bukan anggota (Gate lihat-berkas-lomba yang menentukan)
Route::get('/lomba/{lomba}/berkas/{berkas}', [LombaController::class, 'lihat'])->whereNumber('berkas')
    ->middleware(['auth', 'akun.aktif', 'header.admin'])->name('lomba.berkas.lihat');

// ---------- OAuth: persetujuan konektor MCP (pengurus login Google dulu) ----------
Route::middleware(['auth', 'akun.aktif', 'profil.lengkap', 'header.admin'])->group(function () {
    Route::get('/oauth/authorize', [OAuthController::class, 'izinkanForm'])->name('oauth.authorize');
    Route::post('/oauth/authorize', [OAuthController::class, 'izinkan'])->middleware('throttle:aksi')->name('oauth.authorize.setuju');
});

// ---------- Anggota ----------
Route::prefix('saya')->name('saya.')->middleware(['auth', 'akun.aktif', 'header.admin'])->group(function () use ($slug) {
    Route::get('/profil-awal', [Saya\ProfilController::class, 'awal'])->name('profil.awal');
    Route::post('/profil-awal', [Saya\ProfilController::class, 'simpanAwal'])->name('profil.simpan-awal');
    Route::get('/hapus-akun', [Saya\ProfilController::class, 'hapusForm'])->name('hapus');
    Route::delete('/akun', [Saya\ProfilController::class, 'hapus'])->name('hapus.proses');

    Route::middleware('profil.lengkap')->group(function () use ($slug) {
        Route::get('/', Saya\DasborController::class)->name('dasbor');
        Route::get('/profil', [Saya\ProfilController::class, 'edit'])->name('profil');
        Route::put('/profil', [Saya\ProfilController::class, 'update'])->name('profil.update');
        Route::patch('/direktori', [Saya\ProfilController::class, 'tampilkanDiDirektori'])->middleware('throttle:aksi')->name('direktori');

        Route::post('/acara/{slug}/daftar', [Saya\PendaftaranController::class, 'daftar'])->where('slug', $slug)->middleware('throttle:aksi')->name('acara.daftar');
        Route::delete('/acara/{slug}/daftar', [Saya\PendaftaranController::class, 'batal'])->where('slug', $slug)->name('acara.batal');

        Route::get('/tagihan/{pembayaran}', [Saya\TagihanController::class, 'show'])->name('tagihan');
        Route::post('/tagihan/{pembayaran}/bukti', [Saya\TagihanController::class, 'bukti'])->middleware('throttle:unggah')->name('tagihan.bukti');
        Route::get('/tagihan/{pembayaran}/kuitansi', [Saya\TagihanController::class, 'kuitansi'])->name('tagihan.kuitansi');

        Route::get('/sertifikat/{sertifikat}', [Saya\SertifikatController::class, 'unduh'])->name('sertifikat.unduh');

        Route::get('/sebaran.json', [SebaranController::class, 'detail'])->middleware('throttle:60,1')->name('sebaran');

        Route::get('/kepengurusan', [Saya\KepengurusanController::class, 'index'])->name('kepengurusan.index');
        Route::get('/kepengurusan/{jabatan}', [Saya\KepengurusanController::class, 'show'])->name('kepengurusan.show');
        Route::post('/kepengurusan/{jabatan}/terima', [Saya\KepengurusanController::class, 'terima'])->middleware('throttle:aksi')->name('kepengurusan.terima');
        Route::post('/kepengurusan/{jabatan}/tolak', [Saya\KepengurusanController::class, 'tolak'])->middleware('throttle:aksi')->name('kepengurusan.tolak');
        Route::patch('/kepengurusan/{jabatan}/tampil', [Saya\KepengurusanController::class, 'tampil'])->middleware('throttle:aksi')->name('kepengurusan.tampil');
        Route::post('/kepengurusan/{jabatan}/mundur', [Saya\KepengurusanController::class, 'mundur'])->middleware('throttle:aksi')->name('kepengurusan.mundur');

        Route::get('/voting', [Saya\VotingController::class, 'index'])->name('voting.index');
        Route::get('/voting/{slug}', [Saya\VotingController::class, 'show'])->where('slug', $slug)->name('voting.show');
        Route::post('/voting/{slug}', [Saya\VotingController::class, 'pilih'])->where('slug', $slug)->middleware('throttle:aksi')->name('voting.pilih');

        Route::post('/komentar/{tipe}/{slug}', [Saya\KomentarController::class, 'store'])->whereIn('tipe', array_keys(Komentar::TIPE))->where('slug', $slug)->middleware('throttle:komentar')->name('komentar.kirim');
        Route::delete('/komentar/{komentar}', [Saya\KomentarController::class, 'destroy'])->name('komentar.hapus');

        // Pratinjau tulisan: dari form (belum disimpan; PUT karena form ubah memakai @method('PUT')) dan dari tulisan tersimpan
        Route::match(['post', 'put'], '/tulisan/pratinjau', [PratinjauArtikelController::class, 'form'])->middleware('throttle:aksi')->name('tulisan.pratinjau-form');
        Route::get('/tulisan/{artikel}/pratinjau', [PratinjauArtikelController::class, 'simpanan'])->name('tulisan.pratinjau');

        Route::resource('karya', Saya\KaryaController::class)->except('show')->middleware('throttle:unggah')->parameters(['karya' => 'karya']);
        Route::resource('tulisan', Saya\TulisanController::class)->except('show')->middleware('throttle:unggah')->parameters(['tulisan' => 'artikel']);
    });
});

// ---------- Pengurus & admin ----------
Route::prefix('admin')->name('admin.')->middleware(['auth', 'akun.aktif', 'profil.lengkap', 'can:akses-admin', 'header.admin'])->group(function () {
    Route::get('/', Admin\DasborController::class)->name('dasbor');
    Route::view('/panduan', 'admin.panduan')->name('panduan');

    Route::middleware('can:kelola-acara')->group(function () {
        Route::resource('program', Admin\ProgramController::class)->except('show');
        Route::resource('acara', Admin\AcaraController::class)->except('show')->parameters(['acara' => 'acara']);
        Route::patch('/acara/{acara}/batal', [Admin\AcaraController::class, 'batal'])->name('acara.batal');
        Route::get('/acara/{acara}/foto', [Admin\FotoAcaraController::class, 'index'])->name('acara.foto');
        Route::post('/acara/{acara}/foto', [Admin\FotoAcaraController::class, 'store'])->middleware('throttle:dokumentasi')->name('acara.foto.simpan');
        Route::delete('/foto-acara/{foto}', [Admin\FotoAcaraController::class, 'destroy'])->name('acara.foto.hapus');
        Route::get('/acara/{acara}/peserta', [Admin\PesertaController::class, 'index'])->name('peserta.index');
        Route::patch('/peserta/{pendaftaran}/hadir', [Admin\PesertaController::class, 'hadir'])->name('peserta.hadir');
        Route::get('/acara/{acara}/peserta.csv', [Admin\PesertaController::class, 'ekspor'])->middleware('can:ekspor-data')->name('peserta.ekspor');
        Route::post('/acara/{acara}/sertifikat', [Admin\PesertaController::class, 'terbitkanSertifikat'])->middleware('can:kelola-sertifikat')->name('sertifikat.terbitkan');
        Route::patch('/sertifikat/{sertifikat}/cabut', [Admin\PesertaController::class, 'cabutSertifikat'])->middleware('can:kelola-sertifikat')->name('sertifikat.cabut');
        Route::get('/sertifikat/{sertifikat}/unduh', [Admin\PesertaController::class, 'unduhSertifikat'])->name('sertifikat.unduh');
        Route::delete('/peserta/{pendaftaran}', [Admin\PesertaController::class, 'keluarkan'])->name('peserta.keluarkan');
    });

    Route::middleware('can:kelola-pembayaran')->group(function () {
        Route::get('/pembayaran', [Admin\PembayaranController::class, 'index'])->name('pembayaran.index');
        Route::get('/pembayaran.csv', [Admin\PembayaranController::class, 'ekspor'])->middleware('can:ekspor-data')->name('pembayaran.ekspor');
        Route::get('/pembayaran/{pembayaran}/bukti', [Admin\PembayaranController::class, 'bukti'])->name('pembayaran.bukti');
        Route::patch('/pembayaran/{pembayaran}/lunas', [Admin\PembayaranController::class, 'lunas'])->name('pembayaran.lunas');
        Route::patch('/pembayaran/{pembayaran}/tolak', [Admin\PembayaranController::class, 'tolak'])->name('pembayaran.tolak');
        Route::patch('/pembayaran/{pembayaran}/dikembalikan', [Admin\PembayaranController::class, 'dikembalikan'])->name('pembayaran.dikembalikan');
    });

    Route::middleware('can:kelola-konten')->group(function () {
        Route::get('/karya', [Admin\KaryaController::class, 'index'])->name('karya.index');
        Route::patch('/karya/{karya}/setujui', [Admin\KaryaController::class, 'setujui'])->name('karya.setujui');
        Route::patch('/karya/{karya}/tolak', [Admin\KaryaController::class, 'tolak'])->name('karya.tolak');
        Route::post('/moderasi-ai/periksa/{tipe}/{id}', [Admin\ModerasiAiController::class, 'periksaUlang'])->whereIn('tipe', ['karya', 'artikel'])->whereNumber('id')->middleware('throttle:aksi')->name('moderasi.periksa');
        Route::get('/karya/{karya}/ubah', [Admin\KaryaController::class, 'edit'])->name('karya.edit');
        Route::put('/karya/{karya}', [Admin\KaryaController::class, 'update'])->name('karya.update');
        Route::delete('/karya/{karya}', [Admin\KaryaController::class, 'destroy'])->name('karya.destroy');

        Route::resource('blog', Admin\ArtikelController::class)->except('show')->parameters(['blog' => 'artikel']);
        Route::patch('/blog/{artikel}/setujui', [Admin\ArtikelController::class, 'setujui'])->name('blog.setujui');
        Route::patch('/blog/{artikel}/tolak', [Admin\ArtikelController::class, 'tolak'])->name('blog.tolak');
    });

    Route::middleware('can:kelola-voting')->group(function () {
        Route::resource('voting', Admin\VotingController::class)->except('show');
        Route::patch('/voting/{voting}/tutup', [Admin\VotingController::class, 'tutup'])->name('voting.tutup');
    });

    Route::middleware('can:kelola-lomba')->prefix('lomba')->name('lomba.')->group(function () {
        Route::get('/', [Admin\LombaController::class, 'index'])->name('index');
        Route::post('/{lomba}/juri', [Admin\LombaController::class, 'simpanJuri'])->name('juri.simpan');
        Route::delete('/{lomba}/juri/{juri}', [Admin\LombaController::class, 'hapusJuri'])->name('juri.hapus');
        Route::put('/{lomba}/kriteria', [Admin\LombaController::class, 'kriteria'])->name('kriteria');
        Route::patch('/{lomba}/kunci', [Admin\LombaController::class, 'kunci'])->name('kunci');
        Route::put('/{lomba}/finalis', [Admin\LombaController::class, 'finalis'])->name('finalis');
        Route::post('/{lomba}/voting', [Admin\LombaController::class, 'voting'])->middleware('throttle:aksi')->name('voting');
        Route::put('/{lomba}/juara', [Admin\LombaController::class, 'juara'])->name('juara');
        Route::patch('/{lomba}/umumkan', [Admin\LombaController::class, 'umumkan'])->name('umumkan');
        Route::get('/{lomba}/berkas/{berkas}', [Admin\LombaController::class, 'berkas'])->name('berkas');
    });

    Route::middleware('can:kelola-kepengurusan')->group(function () {
        Route::get('/kepengurusan', [Admin\KepengurusanController::class, 'index'])->name('kepengurusan.index');
        Route::post('/kepengurusan/periode', [Admin\KepengurusanController::class, 'simpanPeriode'])->name('kepengurusan.periode');
        Route::post('/kepengurusan/{periode}/undang', [Admin\KepengurusanController::class, 'undang'])->middleware('throttle:aksi')->name('kepengurusan.undang');
        Route::delete('/kepengurusan/jabatan/{jabatan}/undangan', [Admin\KepengurusanController::class, 'batalkan'])->name('kepengurusan.batal');
        Route::patch('/kepengurusan/jabatan/{jabatan}/copot', [Admin\KepengurusanController::class, 'copot'])->name('kepengurusan.copot');
    });

    Route::middleware('can:kelola-kepengurusan')->group(function () {
        Route::get('/chapter', [Admin\ChapterController::class, 'index'])->name('chapter.index');
        Route::patch('/chapter/{chapter}', [Admin\ChapterController::class, 'putuskan'])->name('chapter.putuskan');
    });
    Route::middleware('can:kelola-kemitraan')->group(function () {
        Route::get('/kemitraan', [Admin\KemitraanController::class, 'index'])->name('kemitraan.index');
        Route::patch('/kemitraan/{permintaan}', [Admin\KemitraanController::class, 'update'])->name('kemitraan.update');
        Route::delete('/kemitraan/{permintaan}', [Admin\KemitraanController::class, 'destroy'])->name('kemitraan.destroy');
    });

    Route::middleware('can:akses-email')->group(function () {
        Route::get('/email', [Admin\EmailController::class, 'index'])->name('email.index');
        Route::post('/email', [Admin\EmailController::class, 'kirim'])->middleware('throttle:aksi')->name('email.kirim');
    });

    Route::get('/minat', Admin\RingkasanController::class)->middleware('can:lihat-ringkasan')->name('minat');
    Route::get('/peta-minat', Admin\PetaMinatController::class)->middleware('can:lihat-peta-minat')->name('peta-minat');

    Route::middleware('can:lihat-data-pribadi')->group(function () {
        Route::get('/anggota', [Admin\AnggotaController::class, 'index'])->name('anggota.index');
        Route::get('/anggota.csv', [Admin\AnggotaController::class, 'ekspor'])->middleware('can:ekspor-data')->name('anggota.ekspor');
        Route::get('/anggota/{user}', [Admin\AnggotaController::class, 'show'])->name('anggota.show');
    });
    Route::middleware('can:kelola-anggota')->group(function () {
        Route::patch('/anggota/{user}/peran', [Admin\AnggotaController::class, 'peran'])->name('anggota.peran');
        Route::patch('/anggota/{user}/blokir', [Admin\AnggotaController::class, 'blokir'])->name('anggota.blokir');
    });

    Route::middleware('can:kelola-pengaturan')->group(function () {
        Route::get('/moderasi-ai', [Admin\ModerasiAiController::class, 'index'])->name('moderasi');
        Route::put('/moderasi-ai/mode', [Admin\ModerasiAiController::class, 'mode'])->name('moderasi.mode');
        Route::put('/moderasi-ai/kunci', [Admin\ModerasiAiController::class, 'kunci'])->middleware('throttle:aksi')->name('moderasi.kunci');
        Route::get('/pengaturan', [Admin\PengaturanController::class, 'edit'])->name('pengaturan');
        Route::put('/pengaturan', [Admin\PengaturanController::class, 'update'])->name('pengaturan.update');
    });

    Route::get('/token-api', [Admin\TokenApiController::class, 'index'])->name('token-api.index');
    Route::post('/token-api', [Admin\TokenApiController::class, 'store'])->middleware('throttle:aksi')->name('token-api.store');
    Route::delete('/token-api/{token}', [Admin\TokenApiController::class, 'destroy'])->name('token-api.destroy');

    Route::get('/audit', Admin\AuditController::class)->middleware('can:lihat-audit')->name('audit');
});
