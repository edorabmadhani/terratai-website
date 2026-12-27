<?php

namespace App\Api;

use App\Http\Controllers\Admin;
use App\Http\Controllers\Saya\KomentarController;
use App\Models\Acara;
use App\Models\Artikel;
use App\Models\Chapter;
use App\Models\FotoAcara;
use App\Models\JabatanPengurus;
use App\Models\Karya;
use App\Models\Komentar;
use App\Models\LogAudit;
use App\Models\ModerasiOtomatis;
use App\Models\Pembayaran;
use App\Models\PendaftaranAcara;
use App\Models\PeriodeKepengurusan;
use App\Models\PermintaanKemitraan;
use App\Models\Program;
use App\Models\Sertifikat;
use App\Models\SiaranEmail;
use App\Models\User;
use App\Models\Voting;
use App\Services\Moderasi\KunciModerasi;
use App\Services\Moderasi\LayananModerasi;
use App\Support\Audit;
use App\Support\DaftarPengaturan;
use App\Support\Minat;
use App\Support\Situs;
use Illuminate\Http\Request;

/**
 * Semua aksi panel pengurus untuk API (/api/v1) dan MCP (/mcp). Satu definisi, dua pintu.
 * Menambah fitur panel = tambah aksinya di sini + tes di tests/Feature/ApiPanelTest.php.
 */
class Katalog
{
    private static ?array $daftar = null;

    /** @return array<string, Aksi> */
    public static function semua(): array
    {
        return self::$daftar ??= collect([...self::baca(), ...self::ubah()])->keyBy('nama')->all();
    }

    public static function cari(string $nama): ?Aksi
    {
        return self::semua()[$nama] ?? null;
    }

    /** Aksi yang bisa dijalankan token ini (izin + Gate). @return array<string, Aksi> */
    public static function untuk(Konteks $k): array
    {
        return array_filter(self::semua(), fn (Aksi $a) => $k->token->boleh($a->izinDibutuhkan()) && $k->user->can($a->gate));
    }

    private const HALAMAN = ['halaman' => ['integer', false, 'Nomor halaman (mulai 1).', null]];

    private static function hal(array $p): int
    {
        return max(1, (int) ($p['halaman'] ?? 1));
    }

    /** @return list<Aksi> */
    private static function baca(): array
    {
        return [
            new Aksi('ringkasan_panel', 'Ringkasan panel', 'Angka utama dasbor pengurus: anggota, acara mendatang, antrean verifikasi/refund/moderasi, kemitraan baru.', 'baca', 'akses-admin',
                baca: fn () => [
                    'anggota_aktif' => User::query()->aktif()->count(),
                    'anggota_baru_7_hari' => User::query()->aktif()->where('profil_lengkap_at', '>=', now()->subDays(7))->count(),
                    'acara_mendatang' => Acara::query()->mendatang()->count(),
                    'pembayaran_perlu_verifikasi' => Pembayaran::where('status', Pembayaran::MENUNGGU)->whereNotNull('bukti_berkas')->count(),
                    'antrean_refund' => Pembayaran::where('status', Pembayaran::MINTA_REFUND)->count(),
                    'karya_menunggu' => Karya::where('status', Karya::MENUNGGU)->count(),
                    'tulisan_menunggu' => Artikel::where('status', Artikel::MENUNGGU)->count(),
                    'kemitraan_baru' => PermintaanKemitraan::where('status', PermintaanKemitraan::BARU)->count(),
                    'acara_selesai_tanpa_sertifikat' => Acara::query()->selesai()->where('sertifikat_aktif', true)->whereDoesntHave('sertifikat')->pluck('judul', 'id'),
                ]),

            // ---------- Kepengurusan ----------
            new Aksi('daftar_kepengurusan', 'Kepengurusan', 'Periode kepengurusan dan jabatan di dalamnya (aktif, undangan, berakhir), plus daftar hak per jabatan.', 'baca', 'kelola-kepengurusan',
                param: ['periode_id' => ['integer', false, 'Bawaan: periode yang sedang berjalan.', null]],
                baca: function (array $p, Konteks $k) {
                    $periode = isset($p['periode_id']) ? PeriodeKepengurusan::find((int) $p['periode_id']) : (PeriodeKepengurusan::berjalan() ?? PeriodeKepengurusan::orderByDesc('mulai')->first());

                    return [
                        'periode' => $periode ? Bentuk::periode($periode) : null,
                        'semua_periode' => PeriodeKepengurusan::orderByDesc('mulai')->get()->map(fn ($x) => Bentuk::periode($x))->all(),
                        'jabatan' => $periode ? $periode->jabatan()->with(['user', 'pengundang'])->get()->sortBy(fn ($j) => $j->urutan())->values()->map(fn ($j) => Bentuk::jabatan($j, $k))->all() : [],
                        'hak_per_jabatan' => collect(JabatanPengurus::semuaJabatan())->map(fn ($label, $kode) => ['label' => $label, 'hak' => JabatanPengurus::hakUntuk($kode)])->all(),
                    ];
                }),

            // ---------- Acara ----------
            new Aksi('daftar_acara', 'Daftar acara', 'Acara per status, seperti tab di panel.', 'baca', 'kelola-acara',
                param: ['status' => ['string', false, 'Bawaan: mendatang.', ['mendatang', 'selesai', 'draf', 'batal']]] + self::HALAMAN,
                baca: function (array $p) {
                    $q = Acara::query()->denganKursi()->withCount(['pendaftaran as daftar_tunggu' => fn ($x) => $x->where('status', PendaftaranAcara::DAFTAR_TUNGGU)]);
                    $q = match ($p['status'] ?? 'mendatang') {
                        'selesai' => $q->where('status', Acara::TERBIT)->where('selesai_at', '<', now())->orderByDesc('mulai_at'),
                        'draf' => $q->where('status', Acara::DRAF)->orderBy('mulai_at'),
                        'batal' => $q->where('status', Acara::BATAL)->orderByDesc('mulai_at'),
                        default => $q->where('status', Acara::TERBIT)->where('selesai_at', '>=', now())->orderBy('mulai_at'),
                    };

                    return Bentuk::halaman($q->paginate(20, ['*'], 'page', self::hal($p)), fn ($a) => Bentuk::acara($a));
                }),
            new Aksi('detail_acara', 'Detail acara', 'Semua isian acara termasuk pemateri dan tautan online.', 'baca', 'kelola-acara',
                param: ['acara_id' => ['integer', true, 'ID acara.', null]], model: ['acara_id' => [Acara::class, 'acara']],
                baca: fn ($p, $k, $m) => Bentuk::acara(Acara::query()->denganKursi()->with('pemateri')->find($m['acara']->id), true)),
            new Aksi('daftar_peserta', 'Peserta acara', 'Peserta, status, kehadiran, laporan pemasukan, dan sertifikat satu acara.', 'baca', 'kelola-acara',
                param: ['acara_id' => ['integer', true, 'ID acara.', null]], model: ['acara_id' => [Acara::class, 'acara']],
                baca: function ($p, Konteks $k, $m) {
                    $acara = $m['acara'];
                    $peserta = $acara->pendaftaran()->with(['user' => fn ($q) => $q->withTrashed(), 'pembayaran'])->orderBy('created_at')->get();
                    $tagihan = Pembayaran::whereIn('pendaftaran_acara_id', $peserta->pluck('id'))->get();

                    return [
                        'acara' => Bentuk::acara($acara),
                        'peserta' => $peserta->map(fn ($x) => Bentuk::pendaftaran($x, $k))->values()->all(),
                        'laporan' => [
                            'lunas' => $tagihan->where('status', Pembayaran::LUNAS)->count(),
                            'pemasukan' => (int) $tagihan->where('status', Pembayaran::LUNAS)->sum('total'),
                            'menunggu' => $tagihan->where('status', Pembayaran::MENUNGGU)->count(),
                            'kedaluwarsa' => $tagihan->where('status', Pembayaran::KEDALUWARSA)->count(),
                            'refund' => $tagihan->whereIn('status', [Pembayaran::MINTA_REFUND, Pembayaran::DIKEMBALIKAN])->count(),
                        ],
                        'sertifikat' => $acara->sertifikat()->orderBy('nomor')->get()->map(fn ($s) => Bentuk::sertifikat($s))->values()->all(),
                    ];
                }),
            new Aksi('daftar_foto_acara', 'Foto kegiatan', 'Foto dokumentasi satu acara.', 'baca', 'kelola-acara',
                param: ['acara_id' => ['integer', true, 'ID acara.', null]], model: ['acara_id' => [Acara::class, 'acara']],
                baca: fn ($p, $k, $m) => $m['acara']->dokumentasi()->get()->map(fn ($f) => ['id' => $f->id, 'url' => $f->path, 'mini' => $f->mini, 'lebar' => $f->lebar, 'tinggi' => $f->tinggi])->values()->all()),

            // ---------- Program & chapter ----------
            new Aksi('daftar_program', 'Daftar program', 'Semua program tetap komunitas (termasuk draf) sesuai urutan tampil.', 'baca', 'kelola-acara',
                baca: fn () => Program::query()->withCount('acara')->orderBy('urutan')->orderBy('id')->get()->map(fn ($x) => Bentuk::program($x))->all()),
            new Aksi('daftar_chapter', 'Daftar chapter', 'Pengajuan dan chapter aktif. Email/WA pengaju butuh izin data pribadi.', 'baca', 'kelola-kepengurusan',
                param: ['status' => ['string', false, 'Kosong = semua.', array_keys(Chapter::STATUS)]] + self::HALAMAN,
                baca: fn (array $p, Konteks $k) => Bentuk::halaman(
                    Chapter::with(['pengaju', 'penangan'])->when($p['status'] ?? null, fn ($q, $s) => $q->where('status', $s))->latest('id')->paginate(20, ['*'], 'page', self::hal($p)),
                    fn ($x) => Bentuk::chapter($x, $k))),

            // ---------- Pembayaran ----------
            new Aksi('daftar_pembayaran', 'Daftar pembayaran', 'Tagihan per tab panel. Cari berdasarkan nominal, nama, atau email.', 'baca', 'kelola-pembayaran',
                param: ['tab' => ['string', false, 'Bawaan: verifikasi.', array_keys(Admin\PembayaranController::TAB)], 'cari' => ['string', false, 'Nominal, nama, atau email.', null]] + self::HALAMAN,
                baca: function (array $p, Konteks $k) {
                    $q = Pembayaran::with(['pendaftaran.acara', 'user' => fn ($u) => $u->withTrashed()]);
                    $q = match ($p['tab'] ?? 'verifikasi') {
                        'menunggu' => $q->where('status', Pembayaran::MENUNGGU)->whereNull('bukti_berkas')->orderBy('batas_bayar_at'),
                        'refund' => $q->where('status', Pembayaran::MINTA_REFUND)->oldest('updated_at'),
                        'lunas' => $q->where('status', Pembayaran::LUNAS)->latest('dibayar_at'),
                        'selesai' => $q->whereIn('status', [Pembayaran::KEDALUWARSA, Pembayaran::DIKEMBALIKAN, Pembayaran::DITOLAK])->latest('updated_at'),
                        default => $q->where('status', Pembayaran::MENUNGGU)->whereNotNull('bukti_berkas')->oldest('bukti_diunggah_at'),
                    };
                    $cari = trim((string) ($p['cari'] ?? ''));
                    if ($cari !== '') {
                        $angka = (int) preg_replace('/\D/', '', $cari);
                        $q->where(fn ($w) => $w->where('total', $angka)->orWhereHas('user', fn ($u) => $u->where('nama', 'like', "%{$cari}%")
                            ->when($k->bolehPribadi(), fn ($e) => $e->orWhere('email', 'like', "%{$cari}%"))));
                    }

                    return Bentuk::halaman($q->paginate(30, ['*'], 'page', self::hal($p)), fn ($x) => Bentuk::pembayaran($x, $k));
                }),

            // ---------- Konten ----------
            new Aksi('daftar_karya', 'Daftar karya', 'Karya per status moderasi, dengan hasil moderasi AI terakhir.', 'baca', 'kelola-konten',
                param: ['status' => ['string', false, 'Bawaan: menunggu.', array_keys(Karya::LABEL)]] + self::HALAMAN,
                baca: function (array $p, Konteks $k) {
                    $h = Karya::where('status', $p['status'] ?? Karya::MENUNGGU)->with('pembuat')->oldest('updated_at')->paginate(20, ['*'], 'page', self::hal($p));
                    $ai = ModerasiOtomatis::terakhirUntuk('karya', collect($h->items())->pluck('id'));

                    return Bentuk::halaman($h, fn ($x) => Bentuk::karya($x, $k) + ['moderasi_ai' => self::ai($ai->get($x->id))]);
                }),
            new Aksi('detail_karya', 'Detail karya', 'Isi lengkap satu karya.', 'baca', 'kelola-konten',
                param: ['karya_id' => ['integer', true, 'ID karya.', null]], model: ['karya_id' => [Karya::class, 'karya']],
                baca: fn ($p, $k, $m) => Bentuk::karya($m['karya']->load('pembuat'), $k, true)),
            new Aksi('daftar_tulisan', 'Daftar tulisan blog', 'Tulisan per status (menunggu moderasi lebih dulu).', 'baca', 'kelola-konten',
                param: ['status' => ['string', false, 'Kosong = semua.', array_keys(Artikel::LABEL)]] + self::HALAMAN,
                baca: function (array $p, Konteks $k) {
                    $h = Artikel::with('penulis')->when($p['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
                        ->orderByRaw("case status when 'menunggu' then 0 else 1 end")->latest('updated_at')->paginate(25, ['*'], 'page', self::hal($p));
                    $ai = ModerasiOtomatis::terakhirUntuk('artikel', collect($h->items())->pluck('id'));

                    return Bentuk::halaman($h, fn ($x) => Bentuk::artikel($x, $k) + ['moderasi_ai' => self::ai($ai->get($x->id))]);
                }),
            new Aksi('detail_tulisan', 'Detail tulisan', 'Isi lengkap satu tulisan blog.', 'baca', 'kelola-konten',
                param: ['artikel_id' => ['integer', true, 'ID tulisan.', null]], model: ['artikel_id' => [Artikel::class, 'artikel']],
                baca: fn ($p, $k, $m) => Bentuk::artikel($m['artikel']->load('penulis'), $k, true)),
            new Aksi('daftar_komentar', 'Daftar komentar', 'Komentar terbaru di karya, blog, dan acara; bisa disaring per objek.', 'baca', 'kelola-konten',
                param: ['tipe' => ['string', false, 'Jenis objek.', array_keys(Komentar::TIPE)], 'objek_id' => ['integer', false, 'ID karya/tulisan/acara (bersama tipe).', null]] + self::HALAMAN,
                baca: fn (array $p, Konteks $k) => Bentuk::halaman(
                    Komentar::with('penulis')->when($p['tipe'] ?? null, fn ($q, $t) => $q->where('tipe', $t))
                        ->when($p['objek_id'] ?? null, fn ($q, $id) => $q->where('objek_id', $id))->latest('id')->paginate(50, ['*'], 'page', self::hal($p)),
                    fn ($x) => Bentuk::komentar($x, $k))),
            new Aksi('status_moderasi_ai', 'Status moderasi AI', 'Mode moderasi, kunci terpasang (tanpa nilainya), sisa kuota, rekap 7 hari, dan riwayat.', 'baca', 'kelola-pengaturan',
                baca: function () {
                    $kunci = app(KunciModerasi::class);

                    return [
                        'mode' => $kunci->mode(),
                        'kunci_anthropic_terpasang' => $kunci->petunjuk(KunciModerasi::ANTHROPIC) !== null,
                        'kunci_safe_browsing_terpasang' => $kunci->petunjuk(KunciModerasi::SAFE_BROWSING) !== null,
                        'sisa_kuota_hari_ini' => app(LayananModerasi::class)->sisaKuota(),
                        'rekap_7_hari' => ModerasiOtomatis::where('created_at', '>=', now()->subDays(7))->selectRaw('hasil, count(*) as n')->groupBy('hasil')->pluck('n', 'hasil')->all(),
                        'riwayat' => ModerasiOtomatis::latest('id')->limit(30)->get()->map(fn ($r) => ['subjek' => $r->subjek_tipe, 'subjek_id' => $r->subjek_id] + self::ai($r))->values()->all(),
                    ];
                }),

            // ---------- Voting ----------
            new Aksi('daftar_voting', 'Daftar voting', 'Semua voting dengan jumlah pemilih.', 'baca', 'kelola-voting', param: self::HALAMAN,
                baca: fn (array $p) => Bentuk::halaman(Voting::with('opsi')->withCount('pemilih')->latest()->paginate(20, ['*'], 'page', self::hal($p)), fn ($v) => Bentuk::voting($v))),
            new Aksi('detail_voting', 'Detail voting', 'Pilihan, jumlah suara, pemilih, dan (jika tidak rahasia) siapa memilih apa.', 'baca', 'kelola-voting',
                param: ['voting_id' => ['integer', true, 'ID voting.', null]], model: ['voting_id' => [Voting::class, 'voting']],
                baca: function ($p, Konteks $k, $m) {
                    $v = $m['voting']->load('opsi')->loadCount('pemilih');

                    return Bentuk::voting($v, true) + [
                        'jumlah_anggota_aktif' => User::query()->aktif()->count(),
                        'pemilih' => $v->pemilih()->with('user')->latest()->get()->map(fn ($x) => Bentuk::orang($x->user, $k))->values()->all(),
                        'suara_per_opsi' => $v->rahasia ? null : $v->suara()->with('user')->get()->groupBy('opsi_id')
                            ->map(fn ($s) => $s->map(fn ($x) => $x->user?->nama)->values())->all(),
                    ];
                }),

            // ---------- Kemitraan ----------
            new Aksi('daftar_kemitraan', 'Pengajuan kemitraan', 'Pengajuan dari form /kemitraan. Email/WA pengaju butuh izin data pribadi.', 'baca', 'kelola-kemitraan',
                param: ['status' => ['string', false, 'Kosong = semua.', array_keys(PermintaanKemitraan::STATUS)]] + self::HALAMAN,
                baca: fn (array $p, Konteks $k) => Bentuk::halaman(
                    PermintaanKemitraan::with('penangan')->when($p['status'] ?? null, fn ($q, $s) => $q->where('status', $s))
                        ->orderByRaw("case status when 'baru' then 0 when 'diproses' then 1 else 2 end")->latest()->paginate(20, ['*'], 'page', self::hal($p)),
                    fn ($x) => Bentuk::kemitraan($x, $k))),

            // ---------- Email ----------
            new Aksi('daftar_email', 'Riwayat email pengurus', 'Email yang sudah dikirim pengurus (judul, isi, sasaran, jumlah penerima), terbaru dulu.', 'baca', 'akses-email', param: self::HALAMAN,
                baca: fn (array $p, Konteks $k) => Bentuk::halaman(
                    SiaranEmail::with(['penerima', 'acara', 'pengirim'])->latest()->paginate(20, ['*'], 'page', self::hal($p)),
                    fn ($x) => Bentuk::siaran($x, $k))),

            // ---------- Anggota ----------
            new Aksi('ringkasan_minat', 'Ringkasan minat', 'Pengganti rekap survei: minat per kategori & level, hari/jam/format favorit, calon pemateri & pengurus.', 'baca', 'lihat-ringkasan',
                baca: function (array $p, Konteks $k) {
                    $d = app(Admin\RingkasanController::class)()->getData();
                    $orang = fn ($u, $kolom, $topik = null) => (Bentuk::orang($u, $k) ?? []) + ['kesediaan' => $u->{$kolom}] + ($topik ? ['topik' => $u->{$topik}] : []);

                    return [
                        'total_responden' => $d['total'],
                        'belum_konfirmasi' => $d['belumKonfirmasi'],
                        'minat' => collect($d['minat'])->map(fn ($n, $slug) => ['kategori' => $slug, 'label' => Minat::label($slug)] + $n)->values()->all(),
                        'hari' => $d['hari'], 'waktu' => $d['waktu'], 'tools' => $d['tools'], 'format' => $d['format'],
                        'profesi' => $d['profesi'], 'domisili' => $d['domisili'],
                        'calon_pemateri' => $d['pemateri']->map(fn ($u) => $orang($u, 'bersedia_pemateri', 'topik_pemateri'))->all(),
                        'calon_pengurus' => $d['pengurus']->map(fn ($u) => $orang($u, 'bersedia_pengurus'))->all(),
                    ];
                }),
            new Aksi('daftar_anggota', 'Daftar anggota', 'Cari & saring anggota. Email/WA/usia butuh izin data pribadi.', 'baca', 'lihat-data-pribadi',
                param: [
                    'cari' => ['string', false, 'Nama (atau email/nomor WA dengan izin data pribadi).', null],
                    'peran' => ['string', false, 'Saring peran.', User::PERAN],
                    'minat' => ['string', false, 'Slug kategori minat.', Minat::slug()],
                    'kota' => ['string', false, 'Kode kabupaten/kota, contoh 33.02.', null],
                    'status' => ['string', false, 'Saring status akun.', ['belum-lengkap', 'impor', 'diblokir']],
                ] + self::HALAMAN,
                baca: function (array $p, Konteks $k) {
                    if (! $k->bolehPribadi() && isset($p['cari'])) {
                        // Tanpa izin data pribadi: tidak boleh mencari lewat email/nomor WA
                        $p['cari'] = trim(preg_replace('/[\d@]+/', '', $p['cari']));
                    }
                    $q = app(Admin\AnggotaController::class)->query(Request::create('/', 'GET', array_filter($p, fn ($v) => $v !== null && $v !== '')));

                    return Bentuk::halaman($q->paginate(30, ['*'], 'page', self::hal($p)), fn ($u) => Bentuk::anggota($u, $k));
                }),
            new Aksi('detail_anggota', 'Detail anggota', 'Profil, jawaban survei, minat, dan riwayat acara satu anggota (tercatat di log audit).', 'baca', 'lihat-data-pribadi',
                param: ['anggota_id' => ['integer', true, 'ID anggota.', null]], model: ['anggota_id' => [User::class, 'user']],
                baca: function ($p, Konteks $k, $m) {
                    $u = $m['user']->load('minat');
                    Audit::catat('anggota.lihat', $u);

                    return Bentuk::anggota($u, $k, true) + [
                        'acara' => $u->pendaftaran()->with('acara', 'pembayaran')->latest()->get()->map(fn ($x) => [
                            'acara' => $x->acara ? ['id' => $x->acara->id, 'judul' => $x->acara->judul, 'mulai_at' => Bentuk::waktu($x->acara->mulai_at)] : null,
                        ] + Bentuk::pendaftaran($x, $k))->values()->all(),
                    ];
                }),

            new Aksi('cek_email', 'Cek email anggota', 'Menjawab apakah satu email sudah menjadi anggota. Tidak mengirim data lain tentang pemiliknya.', 'baca', 'lihat-data-pribadi', 'cek-email',
                param: ['email' => ['string', true, 'Email akun Google yang dipakai masuk ke situs.', null]], lewatPost: true,
                baca: fn (array $p) => self::cekEmail($p['email'])),

            // ---------- Pengaturan & audit ----------
            new Aksi('pengaturan', 'Pengaturan situs', 'Semua pengaturan situs beserta nilainya sekarang.', 'baca', 'kelola-pengaturan',
                baca: fn () => collect(DaftarPengaturan::bidang())->map(fn ($b, $kunci) => [
                    'kunci' => $kunci, 'label' => $b['label'], 'tipe' => $b['tipe'], 'nilai' => app(Situs::class)->ambil($kunci),
                    'bisa_diubah_lewat_api' => $b['tipe'] !== 'gambar',
                ])->values()->all()),
            new Aksi('log_audit', 'Log audit', 'Catatan aksi penting, terbaru dulu.', 'baca', 'lihat-audit',
                param: ['aksi' => ['string', false, 'Awalan nama aksi, contoh: pembayaran atau api.', null]] + self::HALAMAN,
                baca: fn (array $p, Konteks $k) => Bentuk::halaman(
                    LogAudit::with('pelaku')->when(preg_replace('/[^a-z_.]/', '', (string) ($p['aksi'] ?? '')), fn ($q, $a) => $q->where('aksi', 'like', $a.'%'))
                        ->latest('id')->paginate(50, ['*'], 'page', self::hal($p)),
                    fn ($x) => ['id' => $x->id, 'aksi' => $x->aksi, 'pelaku' => $x->pelaku?->nama, 'subjek' => $x->subjek_tipe, 'subjek_id' => $x->subjek_id, 'data' => $x->data, 'ip' => $x->ip, 'waktu' => Bentuk::waktu($x->created_at)])),
        ];
    }

    /** @return list<Aksi> */
    private static function ubah(): array
    {
        $acara = fn ($m, $id, $k) => Bentuk::acara(Acara::query()->denganKursi()->with('pemateri')->find($id ?? $m['acara']->id), true);
        $karya = fn ($m, $id, $k) => ($x = Karya::withTrashed()->with('pembuat')->find($m['karya']->id)) ? Bentuk::karya($x, $k) : null;
        $artikel = fn ($m, $id, $k) => ($x = Artikel::with('penulis')->find($id ?? $m['artikel']->id)) ? Bentuk::artikel($x, $k) : null;
        $voting = fn ($m, $id, $k) => ($x = Voting::with('opsi')->withCount('pemilih')->find($id ?? $m['voting']->id)) ? Bentuk::voting($x, true) : null;
        $pembayaran = fn ($m, $id, $k) => Bentuk::pembayaran($m['pembayaran']->fresh(['pendaftaran.acara', 'user']), $k);

        $isianAcara = [
            'judul' => ['string', true, '5–120 karakter.', null],
            'ringkasan' => ['string', true, '30–200 karakter.', null],
            'deskripsi' => ['string', false, 'Teks ringan (## subjudul, - daftar, **tebal**, [teks](https://…)).', null],
            'mulai_at' => ['string', true, 'Tanggal & jam mulai, contoh 2026-12-20 09:00 (WIB).', null],
            'selesai_at' => ['string', true, 'Tanggal & jam selesai.', null],
            'format' => ['string', true, 'Format acara.', array_keys(Acara::FORMAT)],
            'lokasi' => ['string', false, 'Wajib untuk offline/hybrid.', null],
            'peta_url' => ['string', false, 'Tautan Google Maps (https).', null],
            'tautan_online' => ['string', false, 'Zoom/Meet (https), wajib untuk online/hybrid. Tidak pernah tampil publik.', null],
            'kuota' => ['integer', false, 'Kosong = tanpa batas.', null],
            'harga' => ['integer', true, 'Rupiah, 0 = gratis.', null],
            'batas_bayar_jam' => ['integer', true, 'Jam kursi ditahan menunggu bayar (1–168).', null],
            'batas_refund_at' => ['string', false, 'Batas pembatalan dengan refund.', null],
            'sertifikat_aktif' => ['boolean', false, 'Terbitkan sertifikat untuk acara ini.', null],
            'program_id' => ['integer', false, 'ID program (lihat daftar_program). Kosong = tidak termasuk program.', null],
            'kategori' => ['string', false, 'Kategori minat.', Minat::slug()],
            'level' => ['string', false, 'Level peserta.', array_keys(Minat::LEVEL)],
            'status' => ['string', true, 'draf atau terbit.', [Acara::DRAF, Acara::TERBIT]],
            'pemateri' => ['string', false, 'Satu baris per pemateri: "Nama | Topik | email anggota (opsional)".', null],
        ];
        $isianProgram = [
            'nama' => ['string', true, '3–80 karakter.', null],
            'ringkasan' => ['string', true, '30–200 karakter.', null],
            'untuk_siapa' => ['string', true, 'Sasaran peserta, maks 120.', null],
            'bentuk' => ['string', true, 'Bentuk kegiatan, maks 120.', null],
            'hasil' => ['string', true, 'Yang didapat peserta, maks 120.', null],
            'deskripsi' => ['string', false, 'Teks ringan (## subjudul, - daftar, **tebal**).', null],
            'ikon' => ['string', true, 'Ikon.', array_keys(Program::IKON)],
            'ajakan' => ['string', true, 'acara = ikut lewat acara, kemitraan = undang Terratai.', array_keys(Program::AJAKAN)],
            'status' => ['string', true, 'draf tidak tampil publik.', array_keys(Program::STATUS)],
            'urutan' => ['integer', true, 'Urutan tampil, kecil dulu.', null],
        ];
        $program = fn ($m, $id, $k) => ($x = Program::withCount('acara')->find($id ?? $m['program']->id)) ? Bentuk::program($x) : null;
        $sebagian = fn (array $param) => collect($param)->map(fn ($x) => [$x[0], false, $x[2], $x[3]])->all();

        return [
            // ---------- Acara ----------
            new Aksi('buat_acara', 'Buat acara', 'Membuat acara baru (foto sampul hanya lewat panel).', 'ubah', 'kelola-acara', 'acara',
                param: $isianAcara, controller: [Admin\AcaraController::class, 'store'], hasil: $acara),
            new Aksi('ubah_acara', 'Ubah acara', 'Ubah sebagian isian acara; isian yang tidak dikirim tetap.', 'ubah', 'kelola-acara', 'acara',
                param: ['acara_id' => ['integer', true, 'ID acara.', null]] + $sebagian($isianAcara), model: ['acara_id' => [Acara::class, 'acara']],
                controller: [Admin\AcaraController::class, 'update'], hasil: $acara,
                isiAwal: fn ($p, $m) => array_merge(self::isianAcara($m['acara']), array_filter($p, fn ($v) => $v !== null))),
            new Aksi('batalkan_acara', 'Batalkan acara', 'Membatalkan acara: peserta dikabari, pembayaran lunas masuk antrean refund.', 'ubah', 'kelola-acara', 'acara',
                param: ['acara_id' => ['integer', true, 'ID acara.', null], 'alasan' => ['string', true, 'Alasan pembatalan untuk peserta (5–300).', null]],
                model: ['acara_id' => [Acara::class, 'acara']], controller: [Admin\AcaraController::class, 'batal'], merusak: true),
            new Aksi('hapus_acara', 'Hapus acara', 'Hanya untuk acara tanpa pendaftar.', 'ubah', 'kelola-acara', 'acara',
                param: ['acara_id' => ['integer', true, 'ID acara.', null]], model: ['acara_id' => [Acara::class, 'acara']],
                controller: [Admin\AcaraController::class, 'destroy'], merusak: true),
            new Aksi('buat_program', 'Buat program', 'Program tetap komunitas di halaman /program.', 'ubah', 'kelola-acara', 'acara',
                param: $isianProgram, controller: [Admin\ProgramController::class, 'store'], hasil: $program),
            new Aksi('ubah_program', 'Ubah program', 'Ubah sebagian isian program; isian yang tidak dikirim tetap.', 'ubah', 'kelola-acara', 'acara',
                param: ['program_id' => ['integer', true, 'ID program.', null]] + $sebagian($isianProgram), model: ['program_id' => [Program::class, 'program']],
                controller: [Admin\ProgramController::class, 'update'], hasil: $program,
                isiAwal: fn ($p, $m) => array_merge($m['program']->only(array_keys($isianProgram)), array_filter($p, fn ($v) => $v !== null))),
            new Aksi('hapus_program', 'Hapus program', 'Acara di dalamnya tetap ada, hanya lepas dari program.', 'ubah', 'kelola-acara', 'acara',
                param: ['program_id' => ['integer', true, 'ID program.', null]], model: ['program_id' => [Program::class, 'program']],
                controller: [Admin\ProgramController::class, 'destroy'], merusak: true),
            new Aksi('tandai_hadir', 'Presensi peserta', 'Catat (atau batalkan) kehadiran peserta terdaftar.', 'ubah', 'kelola-acara', 'acara',
                param: ['pendaftaran_id' => ['integer', true, 'ID pendaftaran (dari daftar_peserta).', null], 'hadir' => ['boolean', true, 'true = hadir, false = batalkan.', null]],
                model: ['pendaftaran_id' => [PendaftaranAcara::class, 'pendaftaran']], controller: [Admin\PesertaController::class, 'hadir'],
                hasil: fn ($m, $id, $k) => Bentuk::pendaftaran($m['pendaftaran']->fresh(['user', 'pembayaran']), $k)),
            new Aksi('keluarkan_peserta', 'Keluarkan peserta', 'Mengeluarkan peserta; yang sudah lunas masuk antrean refund.', 'ubah', 'kelola-acara', 'acara',
                param: ['pendaftaran_id' => ['integer', true, 'ID pendaftaran.', null]], model: ['pendaftaran_id' => [PendaftaranAcara::class, 'pendaftaran']],
                controller: [Admin\PesertaController::class, 'keluarkan'], merusak: true),
            new Aksi('terbitkan_sertifikat', 'Terbitkan sertifikat', 'Terbitkan sertifikat untuk yang hadir + pemateri (aman diulang).', 'ubah', 'kelola-sertifikat', 'acara',
                param: ['acara_id' => ['integer', true, 'ID acara.', null]], model: ['acara_id' => [Acara::class, 'acara']],
                controller: [Admin\PesertaController::class, 'terbitkanSertifikat']),
            new Aksi('cabut_sertifikat', 'Cabut sertifikat', 'Mencabut sertifikat; halaman verifikasi menampilkan "dicabut".', 'ubah', 'kelola-sertifikat', 'acara',
                param: ['sertifikat_id' => ['integer', true, 'ID sertifikat.', null], 'alasan' => ['string', true, 'Alasan (5–200).', null]],
                model: ['sertifikat_id' => [Sertifikat::class, 'sertifikat']], controller: [Admin\PesertaController::class, 'cabutSertifikat'], merusak: true),
            new Aksi('hapus_foto_acara', 'Hapus foto kegiatan', 'Menghapus satu foto dokumentasi beserta berkasnya.', 'ubah', 'kelola-acara', 'acara',
                param: ['foto_id' => ['integer', true, 'ID foto.', null]], model: ['foto_id' => [FotoAcara::class, 'foto']],
                controller: [Admin\FotoAcaraController::class, 'destroy'], merusak: true),

            // ---------- Pembayaran ----------
            new Aksi('tandai_lunas', 'Tandai lunas', 'Dana sudah dicocokkan dengan mutasi rekening. Bila kursi tak bisa diberikan, otomatis masuk antrean refund.', 'ubah', 'kelola-pembayaran', 'pembayaran',
                param: ['pembayaran_id' => ['integer', true, 'ID tagihan.', null]], model: ['pembayaran_id' => [Pembayaran::class, 'pembayaran']],
                controller: [Admin\PembayaranController::class, 'lunas'], hasil: $pembayaran, wajibAlasan: true),
            new Aksi('tolak_bukti', 'Tolak bukti bayar', 'Bukti tidak cocok; peserta diminta mengunggah ulang.', 'ubah', 'kelola-pembayaran', 'pembayaran',
                param: ['pembayaran_id' => ['integer', true, 'ID tagihan.', null], 'alasan' => ['string', true, 'Alasan untuk peserta (5–200).', null]],
                model: ['pembayaran_id' => [Pembayaran::class, 'pembayaran']], controller: [Admin\PembayaranController::class, 'tolak'], hasil: $pembayaran),
            new Aksi('tandai_dikembalikan', 'Catat refund', 'Dana refund sudah ditransfer balik ke peserta.', 'ubah', 'kelola-pembayaran', 'pembayaran',
                param: ['pembayaran_id' => ['integer', true, 'ID tagihan.', null], 'catatan' => ['string', false, 'Catatan transfer (maks 200).', null]],
                model: ['pembayaran_id' => [Pembayaran::class, 'pembayaran']], controller: [Admin\PembayaranController::class, 'dikembalikan'], hasil: $pembayaran, wajibAlasan: true),

            // ---------- Konten ----------
            new Aksi('setujui_karya', 'Setujui karya', 'Karya tayang dan pembuat dikabari lewat email.', 'ubah', 'kelola-konten', 'konten',
                param: ['karya_id' => ['integer', true, 'ID karya.', null]], model: ['karya_id' => [Karya::class, 'karya']],
                controller: [Admin\KaryaController::class, 'setujui'], hasil: $karya),
            new Aksi('tolak_karya', 'Kembalikan karya', 'Karya dikembalikan ke pembuat dengan catatan perbaikan.', 'ubah', 'kelola-konten', 'konten',
                param: ['karya_id' => ['integer', true, 'ID karya.', null], 'catatan' => ['string', true, 'Catatan perbaikan (5–300).', null]],
                model: ['karya_id' => [Karya::class, 'karya']], controller: [Admin\KaryaController::class, 'tolak'], hasil: $karya),
            new Aksi('ubah_karya', 'Ubah karya', 'Merapikan karya (status tetap). Isian yang tidak dikirim tetap.', 'ubah', 'kelola-konten', 'konten',
                param: [
                    'karya_id' => ['integer', true, 'ID karya.', null],
                    'judul' => ['string', false, '4–120 karakter.', null], 'ringkasan' => ['string', false, '20–200 karakter.', null],
                    'deskripsi' => ['string', false, 'Teks ringan, maks 5000.', null], 'tautan' => ['string', false, 'https://…', null],
                    'kategori' => ['string', false, 'Kategori minat.', Minat::slug()],
                ],
                model: ['karya_id' => [Karya::class, 'karya']], controller: [Admin\KaryaController::class, 'update'], hasil: $karya,
                isiAwal: fn ($p, $m) => array_merge($m['karya']->only('judul', 'ringkasan', 'deskripsi', 'tautan', 'kategori'), array_filter($p, fn ($v) => $v !== null))),
            new Aksi('hapus_karya', 'Hapus karya', 'Menghapus karya beserta fotonya.', 'ubah', 'kelola-konten', 'konten',
                param: ['karya_id' => ['integer', true, 'ID karya.', null]], model: ['karya_id' => [Karya::class, 'karya']],
                controller: [Admin\KaryaController::class, 'destroy'], merusak: true),
            new Aksi('buat_tulisan', 'Tulis artikel blog', 'Tulisan pengurus: aksi "terbit" langsung terbit (atau terjadwal), "draf" disimpan.', 'ubah', 'kelola-konten', 'konten',
                param: self::isianTulisan(true), controller: [Admin\ArtikelController::class, 'store'], hasil: $artikel),
            new Aksi('ubah_tulisan', 'Ubah artikel blog', 'Ubah sebagian; isian yang tidak dikirim tetap. Seperti di panel, aksi selain "terbit" menjadikannya draf.', 'ubah', 'kelola-konten', 'konten',
                param: ['artikel_id' => ['integer', true, 'ID tulisan.', null]] + self::isianTulisan(false), model: ['artikel_id' => [Artikel::class, 'artikel']],
                controller: [Admin\ArtikelController::class, 'update'], hasil: $artikel,
                isiAwal: fn ($p, $m) => array_merge(
                    $m['artikel']->only('judul', 'ringkasan', 'isi', 'kategori', 'acara_id')
                        + ['terbit_at' => $m['artikel']->terbit_at?->format('Y-m-d H:i:s'), 'aksi' => $m['artikel']->status === Artikel::TERBIT ? 'terbit' : 'draf'],
                    array_filter($p, fn ($v) => $v !== null))),
            new Aksi('setujui_tulisan', 'Setujui tulisan', 'Tulisan anggota terbit dan penulis dikabari.', 'ubah', 'kelola-konten', 'konten',
                param: ['artikel_id' => ['integer', true, 'ID tulisan.', null]], model: ['artikel_id' => [Artikel::class, 'artikel']],
                controller: [Admin\ArtikelController::class, 'setujui'], hasil: $artikel),
            new Aksi('tolak_tulisan', 'Kembalikan tulisan', 'Tulisan dikembalikan ke penulis dengan catatan.', 'ubah', 'kelola-konten', 'konten',
                param: ['artikel_id' => ['integer', true, 'ID tulisan.', null], 'catatan' => ['string', true, 'Catatan perbaikan (5–300).', null]],
                model: ['artikel_id' => [Artikel::class, 'artikel']], controller: [Admin\ArtikelController::class, 'tolak'], hasil: $artikel),
            new Aksi('hapus_tulisan', 'Hapus tulisan', 'Menghapus tulisan beserta sampulnya.', 'ubah', 'kelola-konten', 'konten',
                param: ['artikel_id' => ['integer', true, 'ID tulisan.', null]], model: ['artikel_id' => [Artikel::class, 'artikel']],
                controller: [Admin\ArtikelController::class, 'destroy'], merusak: true),
            new Aksi('periksa_ulang_moderasi', 'Periksa ulang (AI)', 'Jadwalkan ulang pemeriksaan otomatis untuk satu karya/tulisan.', 'ubah', 'kelola-konten', 'konten',
                param: ['tipe' => ['string', true, 'Jenis.', ['karya', 'artikel']], 'id' => ['integer', true, 'ID karya/tulisan.', null]],
                controller: [Admin\ModerasiAiController::class, 'periksaUlang'], skalar: ['tipe' => 'tipe', 'id' => 'id']),
            new Aksi('hapus_komentar', 'Hapus komentar', 'Menghapus satu komentar (tercatat di log audit).', 'ubah', 'kelola-konten', 'konten',
                param: ['komentar_id' => ['integer', true, 'ID komentar.', null]], model: ['komentar_id' => [Komentar::class, 'komentar']],
                controller: [KomentarController::class, 'destroy'], merusak: true),

            // ---------- Voting ----------
            new Aksi('buat_voting', 'Buat voting', 'Voting baru. Pilihan jawaban: satu per baris.', 'ubah', 'kelola-voting', 'voting',
                param: self::isianVoting(true), controller: [Admin\VotingController::class, 'store'], hasil: $voting),
            new Aksi('ubah_voting', 'Ubah voting', 'Ubah sebagian. Setelah ada suara: pilihan, jenis, rahasia, dan waktu mulai terkunci.', 'ubah', 'kelola-voting', 'voting',
                param: ['voting_id' => ['integer', true, 'ID voting.', null]] + self::isianVoting(false), model: ['voting_id' => [Voting::class, 'voting']],
                controller: [Admin\VotingController::class, 'update'], hasil: $voting,
                isiAwal: fn ($p, $m) => array_merge(self::isianVotingTersimpan($m['voting']), array_filter($p, fn ($v) => $v !== null))),
            new Aksi('tutup_voting', 'Tutup voting', 'Menutup voting yang sedang dibuka sekarang juga.', 'ubah', 'kelola-voting', 'voting',
                param: ['voting_id' => ['integer', true, 'ID voting.', null]], model: ['voting_id' => [Voting::class, 'voting']],
                controller: [Admin\VotingController::class, 'tutup'], hasil: $voting),
            new Aksi('hapus_voting', 'Hapus voting', 'Menghapus voting.', 'ubah', 'kelola-voting', 'voting',
                param: ['voting_id' => ['integer', true, 'ID voting.', null]], model: ['voting_id' => [Voting::class, 'voting']],
                controller: [Admin\VotingController::class, 'destroy'], merusak: true),

            // ---------- Kemitraan ----------
            new Aksi('ubah_kemitraan', 'Tangani pengajuan kemitraan', 'Ubah status dan catatan internal.', 'ubah', 'kelola-kemitraan', 'kemitraan',
                param: [
                    'permintaan_id' => ['integer', true, 'ID pengajuan.', null],
                    'status' => ['string', false, 'Status baru.', array_keys(PermintaanKemitraan::STATUS)],
                    'catatan_internal' => ['string', false, 'Catatan pengurus (maks 2000).', null],
                ],
                model: ['permintaan_id' => [PermintaanKemitraan::class, 'permintaan']], controller: [Admin\KemitraanController::class, 'update'],
                isiAwal: fn ($p, $m) => array_merge($m['permintaan']->only('status', 'catatan_internal'), array_filter($p, fn ($v) => $v !== null)),
                hasil: fn ($m, $id, $k) => Bentuk::kemitraan($m['permintaan']->fresh('penangan'), $k)),
            new Aksi('hapus_kemitraan', 'Hapus pengajuan kemitraan', 'Untuk spam.', 'ubah', 'kelola-kemitraan', 'kemitraan',
                param: ['permintaan_id' => ['integer', true, 'ID pengajuan.', null]], model: ['permintaan_id' => [PermintaanKemitraan::class, 'permintaan']],
                controller: [Admin\KemitraanController::class, 'destroy'], merusak: true),

            // ---------- Email ----------
            new Aksi('kirim_email', 'Kirim email',
                'Kirim email ke satu anggota, peserta acara, atau semua anggota aktif (yang berhenti berlangganan dilewati). Selalu kirim "uji" ke diri sendiri dulu, '
                .'tunjukkan isi dan jumlah penerima ke pengguna, lalu kirim hanya setelah disetujui. Tidak bisa ditarik. Tautan hanya ke domain situs atau whatsapp.com. '
                .'Batas per 24 jam: semua 2, per acara 3, satu anggota 20, uji 10.',
                'ubah', 'akses-email', 'email',
                param: [
                    'sasaran' => ['string', true, 'uji = hanya ke pemilik token.', array_keys(SiaranEmail::SASARAN)],
                    'anggota_id' => ['integer', false, 'Wajib untuk sasaran anggota (ID dari daftar_anggota).', null],
                    'acara_id' => ['integer', false, 'Wajib untuk sasaran acara (ID dari daftar_acara).', null],
                    'status_peserta' => ['string', false, 'Untuk sasaran acara. Bawaan: terdaftar.', array_keys(SiaranEmail::STATUS_PESERTA)],
                    'subjek' => ['string', true, 'Judul email, 5–120 karakter.', null],
                    'isi' => ['string', true, '20–5000 karakter. Paragraf dipisah baris kosong; sapaan "Halo [nama]" dan salam penutup otomatis.', null],
                    'tautan' => ['string', false, 'URL tombol (https, domain situs ini atau whatsapp.com).', null],
                    'label_tautan' => ['string', false, 'Teks tombol, maks 40.', null],
                ],
                controller: [Admin\EmailController::class, 'kirim'], merusak: true,
                isiAwal: fn ($p) => ['user_id' => $p['anggota_id'] ?? null] + collect($p)->except('anggota_id')->all(),
                hasil: fn ($m, $id, $k) => ($x = SiaranEmail::where('dikirim_oleh', $k->user->id)->latest('id')->first()) ? Bentuk::siaran($x, $k) : null),

            // ---------- Kepengurusan ----------
            new Aksi('undang_pengurus', 'Undang pengurus', 'Kirim undangan jabatan ke anggota terdaftar (profil lengkap, 18+). Anggota menerima/menolak sendiri dari dasbornya; hak panel aktif setelah diterima.', 'ubah', 'kelola-kepengurusan', 'kepengurusan',
                param: [
                    'periode_id' => ['integer', true, 'ID periode (lihat daftar_kepengurusan).', null],
                    'anggota_id' => ['integer', true, 'ID anggota yang diundang.', null],
                    'jabatan' => ['string', true, 'Jabatan.', array_keys(JabatanPengurus::semuaJabatan())],
                    'koordinator' => ['boolean', false, 'Untuk divisi: true = koordinator, false = anggota divisi.', null],
                ],
                model: ['periode_id' => [PeriodeKepengurusan::class, 'periode']], controller: [Admin\KepengurusanController::class, 'undang'], wajibAlasan: true,
                isiAwal: fn ($p) => ['user_id' => $p['anggota_id'] ?? null, 'jabatan' => $p['jabatan'] ?? null, 'koordinator' => $p['koordinator'] ?? false],
                hasil: fn ($m, $id, $k) => ($j = JabatanPengurus::where('periode_id', $m['periode']->id)->latest('id')->first()) ? Bentuk::jabatan($j, $k) : null),
            new Aksi('batalkan_undangan_pengurus', 'Batalkan undangan pengurus', 'Hanya undangan yang belum dijawab.', 'ubah', 'kelola-kepengurusan', 'kepengurusan',
                param: ['jabatan_id' => ['integer', true, 'ID jabatan/undangan.', null]], model: ['jabatan_id' => [JabatanPengurus::class, 'jabatan']],
                controller: [Admin\KepengurusanController::class, 'batalkan'], wajibAlasan: true, merusak: true,
                hasil: fn ($m, $id, $k) => Bentuk::jabatan($m['jabatan']->fresh(['user', 'pengundang']), $k)),
            new Aksi('copot_pengurus', 'Copot pengurus', 'Akhiri jabatan aktif; hak panel langsung dicabut dan peran kembali anggota bila tidak punya jabatan lain.', 'ubah', 'kelola-kepengurusan', 'kepengurusan',
                param: ['jabatan_id' => ['integer', true, 'ID jabatan.', null], 'alasan' => ['string', true, 'Alasan dicopot (5–200 karakter, tercatat di riwayat jabatan).', null]],
                model: ['jabatan_id' => [JabatanPengurus::class, 'jabatan']], controller: [Admin\KepengurusanController::class, 'copot'], wajibAlasan: true, merusak: true,
                hasil: fn ($m, $id, $k) => Bentuk::jabatan($m['jabatan']->fresh(['user', 'pengundang']), $k)),

            new Aksi('putuskan_chapter', 'Putuskan chapter', 'Setujui/tolak pengajuan, atau nonaktifkan/aktifkan lagi chapter. Pengaju dikabari lewat email.', 'ubah', 'kelola-kepengurusan', 'kepengurusan',
                param: [
                    'chapter_id' => ['integer', true, 'ID chapter (lihat daftar_chapter).', null],
                    'status' => ['string', true, 'Status baru.', [Chapter::DISETUJUI, Chapter::DITOLAK, Chapter::NONAKTIF]],
                    'pesan' => ['string', false, 'Pesan untuk pengaju (5–500), wajib kecuali disetujui.', null],
                ],
                model: ['chapter_id' => [Chapter::class, 'chapter']], controller: [Admin\ChapterController::class, 'putuskan'], wajibAlasan: true,
                hasil: fn ($m, $id, $k) => Bentuk::chapter($m['chapter']->fresh(['pengaju', 'penangan']), $k)),

            // ---------- Anggota ----------
            new Aksi('ubah_peran', 'Ubah peran anggota', 'Aturan sama dengan panel: hanya target di bawah peranmu; superadmin baru hanya lewat server.', 'ubah', 'kelola-anggota', 'anggota-kelola',
                param: ['anggota_id' => ['integer', true, 'ID anggota.', null], 'peran' => ['string', true, 'Peran baru.', User::PERAN]],
                model: ['anggota_id' => [User::class, 'user']], controller: [Admin\AnggotaController::class, 'peran'], wajibAlasan: true,
                hasil: fn ($m, $id, $k) => Bentuk::anggota($m['user']->fresh(), $k)),
            new Aksi('blokir_anggota', 'Blokir / buka blokir', 'Anggota diblokir tidak bisa masuk dan tidak tampil publik.', 'ubah', 'kelola-anggota', 'anggota-kelola',
                param: ['anggota_id' => ['integer', true, 'ID anggota.', null], 'blokir' => ['boolean', true, 'true = blokir, false = buka blokir.', null]],
                model: ['anggota_id' => [User::class, 'user']], controller: [Admin\AnggotaController::class, 'blokir'], wajibAlasan: true, merusak: true,
                hasil: fn ($m, $id, $k) => Bentuk::anggota($m['user']->fresh(), $k)),

            // ---------- Pengaturan ----------
            new Aksi('ubah_pengaturan', 'Ubah pengaturan situs', 'Ubah satu pengaturan (gambar hanya lewat panel). Lihat kunci di aksi "pengaturan".', 'ubah', 'kelola-pengaturan', 'pengaturan',
                param: [
                    'kunci' => ['string', true, 'Kunci pengaturan.', array_keys(array_filter(DaftarPengaturan::bidang(), fn ($b) => $b['tipe'] !== 'gambar'))],
                    'nilai' => ['string', false, 'Nilai baru (saklar: 1/0; kosong = hapus bila boleh kosong).', null],
                ],
                controller: [Admin\PengaturanController::class, 'update'], wajibAlasan: true,
                isiAwal: function ($p) {
                    $situs = app(Situs::class);
                    $isian = collect(DaftarPengaturan::bidang())->reject(fn ($b) => $b['tipe'] === 'gambar')
                        ->map(fn ($b, $kunci) => $b['tipe'] === 'saklar' ? $situs->ambil($kunci) === '1' : $situs->ambil($kunci))->all();
                    $bidang = DaftarPengaturan::bidang()[$p['kunci']];
                    $isian[$p['kunci']] = $bidang['tipe'] === 'saklar' ? in_array($p['nilai'] ?? '', ['1', 'true', 'ya'], true) : (string) ($p['nilai'] ?? '');

                    return $isian;
                }),
            new Aksi('ubah_mode_moderasi', 'Ubah mode moderasi AI', 'Mode moderasi otomatis karya & tulisan.', 'ubah', 'kelola-pengaturan', 'pengaturan',
                param: ['mode' => ['string', true, 'Mode baru.', array_keys(KunciModerasi::MODE)]],
                controller: [Admin\ModerasiAiController::class, 'mode'], wajibAlasan: true),
        ];
    }

    /** Akun diblokir atau terhapus dijawab sama dengan email yang tidak dikenal. @return array{email: string, anggota: bool, status: string} */
    private static function cekEmail(string $email): array
    {
        $email = mb_strtolower(trim($email));
        if (! filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new GalatApi('parameter_tidak_valid', 'Format email tidak valid.', 422, ['email' => ['Format email tidak valid.']]);
        }
        $user = User::query()->whereNull('diblokir_at')->where('email', $email)->first();
        $status = match (true) {
            $user === null => 'tidak_ada',
            $user->profilLengkap() => 'aktif',
            default => 'belum_lengkap',
        };

        return ['email' => $email, 'anggota' => $status === 'aktif', 'status' => $status];
    }

    private static function ai(?ModerasiOtomatis $r): ?array
    {
        return $r ? ['hasil' => $r->hasil, 'mode' => $r->mode, 'ringkasan' => $r->ringkasan, 'pakai_ai' => (bool) $r->pakai_ai, 'waktu' => Bentuk::waktu($r->created_at)] : null;
    }

    private static function isianAcara(Acara $a): array
    {
        return [
            'judul' => $a->judul, 'ringkasan' => $a->ringkasan, 'deskripsi' => $a->deskripsi,
            'mulai_at' => $a->mulai_at?->format('Y-m-d H:i:s'), 'selesai_at' => $a->selesai_at?->format('Y-m-d H:i:s'),
            'format' => $a->format, 'lokasi' => $a->lokasi, 'peta_url' => $a->peta_url, 'tautan_online' => $a->tautan_online,
            'kuota' => $a->kuota, 'harga' => (int) $a->harga, 'batas_bayar_jam' => (int) $a->batas_bayar_jam,
            'batas_refund_at' => $a->batas_refund_at?->format('Y-m-d H:i:s'), 'sertifikat_aktif' => (bool) $a->sertifikat_aktif,
            'program_id' => $a->program_id,
            'kategori' => $a->kategori, 'level' => $a->level, 'status' => $a->status,
            'pemateri' => $a->pemateri()->with('user')->get()->map(fn ($p) => implode(' | ', array_filter([$p->nama, $p->topik, $p->user?->email])))->implode("\n"),
        ];
    }

    private static function isianTulisan(bool $baru): array
    {
        return [
            'judul' => ['string', $baru, '10–140 karakter.', null],
            'ringkasan' => ['string', $baru, '70–160 karakter (deskripsi Google).', null],
            'isi' => ['string', $baru, 'Minimal 200 karakter. Teks ringan: ## subjudul, - daftar, **tebal**, [teks](https://…).', null],
            'kategori' => ['string', false, 'Kategori minat.', Minat::slug()],
            'terbit_at' => ['string', false, 'Tanggal terbit; masa depan = terjadwal, kosong = sekarang.', null],
            'acara_id' => ['integer', false, 'Rekap dari acara (ID acara).', null],
            'aksi' => ['string', $baru, 'terbit atau draf.', ['terbit', 'draf']],
        ];
    }

    private static function isianVoting(bool $baru): array
    {
        return [
            'judul' => ['string', $baru, '5–140 karakter.', null],
            'deskripsi' => ['string', false, 'Maks 3000.', null],
            'jenis' => ['string', $baru, 'satu atau banyak pilihan.', array_keys(Voting::JENIS)],
            'maks_pilihan' => ['integer', false, 'Untuk jenis "banyak" (2–20).', null],
            'rahasia' => ['boolean', false, 'Sembunyikan siapa memilih apa.', null],
            'tampil_hasil' => ['string', $baru, 'Kapan hasil terlihat anggota.', array_keys(Voting::TAMPIL_HASIL)],
            'opsi' => ['string', $baru, 'Pilihan jawaban, satu per baris (2–20).', null],
            'mulai_at' => ['string', $baru, 'Waktu mulai.', null],
            'selesai_at' => ['string', $baru, 'Waktu selesai.', null],
            'aksi' => ['string', $baru, 'terbit atau draf.', ['terbit', 'draf']],
        ];
    }

    private static function isianVotingTersimpan(Voting $v): array
    {
        return [
            'judul' => $v->judul, 'deskripsi' => $v->deskripsi, 'jenis' => $v->jenis, 'maks_pilihan' => $v->maks_pilihan,
            'rahasia' => (bool) $v->rahasia, 'tampil_hasil' => $v->tampil_hasil, 'opsi' => $v->opsi()->orderBy('urutan')->pluck('label')->implode("\n"),
            'mulai_at' => $v->mulai_at?->format('Y-m-d H:i:s'), 'selesai_at' => $v->selesai_at?->format('Y-m-d H:i:s'),
            'aksi' => $v->status === Voting::TERBIT ? 'terbit' : 'draf',
        ];
    }
}
