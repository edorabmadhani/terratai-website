<?php

namespace App\Services\Moderasi;

use App\Jobs\PeriksaKiriman;
use App\Models\Artikel;
use App\Models\Karya;
use App\Models\ModerasiOtomatis;
use App\Notifications\Pemberitahuan;
use App\Support\Audit;
use Closure;
use Throwable;

/**
 * Orkestrasi moderasi otomatis (docs/RANCANGAN-MODERASI-AI.md) + satu pintu setujui/tolak karya & tulisan
 * (dipakai panel pengurus maupun moderasi otomatis, agar notifikasi & audit sama).
 *
 * Urutan: aturan pasti → penelusuran tautan → Safe Browsing → AI. AI tidak pernah bisa membatalkan temuan sebelumnya,
 * dan hanya bisa membuat kiriman LOLOS atau DITAHAN; TOLAK otomatis hanya dari domain terlarang / Safe Browsing.
 */
class LayananModerasi
{
    /** @param (Closure(string): ?PenilaiAi)|null $buatAi (bisa diganti di tes) */
    public function __construct(
        private KunciModerasi $kunci,
        private AturanPasti $aturan,
        private PenelusurTautan $penelusur,
        private ?Closure $buatSafeBrowsing = null,
        private ?Closure $buatAi = null,
    ) {}

    public static function tipe(Karya|Artikel $subjek): string
    {
        return $subjek instanceof Karya ? 'karya' : 'artikel';
    }

    /** Dipanggil setelah anggota mengirim/mengubah karya atau tulisan (status menunggu). */
    public function jadwalkan(Karya|Artikel $subjek): void
    {
        if ($this->kunci->mode() !== 'mati' && $subjek->status === 'menunggu') {
            PeriksaKiriman::dispatch(self::tipe($subjek), $subjek->id, (string) $subjek->updated_at?->toIso8601String())->afterCommit();
        }
    }

    public function periksa(Karya|Artikel $subjek): ModerasiOtomatis
    {
        $tenggat = microtime(true) + 25;
        $mode = $this->kunci->mode();
        $karya = $subjek instanceof Karya;
        $isi = $karya ? (string) $subjek->deskripsi : (string) $subjek->isi;
        $semuaTeks = implode("\n", [$subjek->judul, $subjek->ringkasan, $isi, $karya ? (string) $subjek->tautan : '']);
        $alasan = [];
        $hasil = ModerasiOtomatis::LOLOS;
        $tahan = function (string $why) use (&$hasil, &$alasan) {
            $alasan[] = $why;
            $hasil = $hasil === ModerasiOtomatis::TOLAK ? $hasil : ModerasiOtomatis::TAHAN;
        };
        $tolak = function (string $why) use (&$hasil, &$alasan) {
            $alasan[] = $why;
            $hasil = ModerasiOtomatis::TOLAK;
        };

        // 1. Aturan pasti pada teks kiriman
        $temuanTeks = $this->aturan->periksaTeks($semuaTeks);
        foreach ($temuanTeks as $t) {
            $tahan($t['kategori'] === 'upaya_perintah' ? 'Ada teks yang mencoba memerintah moderator' : "Kata mencurigakan ({$t['kategori']}): \"{$t['cocok']}\"");
        }

        // 2. Telusuri tautan sampai tujuan akhir
        $daftarUrl = AturanPasti::ambilTautan($semuaTeks);
        if (count($daftarUrl) > (int) config('moderasi.maks_tautan')) {
            $tahan('Tautan terlalu banyak ('.count($daftarUrl).')');
            $daftarUrl = array_slice($daftarUrl, 0, (int) config('moderasi.maks_tautan'));
        }
        $tautan = [];
        foreach ($daftarUrl as $url) {
            $t = $this->penelusur->telusuri($url, $tenggat);
            $t['domain'] = null;
            foreach ($t['langkah'] as $langkah) {
                $t['domain'] = $this->aturan->periksaDomain($langkah) ?? $t['domain'];
            }
            if ($t['domain'] === 'terlarang') {
                $tolak("Tautan menuju domain terlarang: {$t['akhir']}");
            } elseif ($t['domain'] === 'jualan') {
                $tahan("Tautan toko/kontak penjual, wajib ditinjau pengurus: {$t['akhir']}");
            }
            if ($t['galat']) {
                $tahan("{$t['galat']}: {$url}");
            } elseif ($t['status'] !== null && ($t['status'] < 200 || $t['status'] >= 300)) {
                $tahan("Tautan menjawab HTTP {$t['status']}: {$url}");
            } elseif ($t['jenis'] && ! str_starts_with($t['jenis'], 'text/') && ! str_contains($t['jenis'], 'html')) {
                $tahan("Tautan langsung mengunduh berkas ({$t['jenis']}): {$t['akhir']}");
            }
            foreach ($this->aturan->periksaTeks(($t['judul'] ?? '').' '.$t['teks']) as $tt) {
                if ($tt['kategori'] !== 'upaya_perintah') {
                    $tahan("Halaman tujuan berisi kata mencurigakan ({$tt['kategori']}): {$t['akhir']}");
                }
            }
            $tautan[] = $t;
        }

        // 3. Google Safe Browsing untuk semua alamat di rantai
        $sb = ['dijalankan' => false, 'temuan' => []];
        $semuaLangkah = array_values(array_unique(array_merge(...array_map(fn ($t) => $t['langkah'], $tautan ?: [['langkah' => []]]))));
        if ($semuaLangkah !== []) {
            $pemeriksa = $this->safeBrowsing();
            if (! $pemeriksa) {
                $tahan('Kunci Google Safe Browsing belum dipasang');
            } else {
                try {
                    $sb = ['dijalankan' => true, 'temuan' => $pemeriksa->periksa($semuaLangkah)];
                    foreach ($sb['temuan'] as $m) {
                        $tolak("Google Safe Browsing menandai {$m['url']} ({$m['ancaman']})");
                    }
                } catch (Throwable $e) {
                    report($e);
                    $tahan('Safe Browsing gagal dihubungi');
                }
            }
        }

        // 4. AI: hanya bila belum pasti ditolak
        $ai = null;
        if ($hasil !== ModerasiOtomatis::TOLAK) {
            $ai = $this->nilaiAi($subjek, $isi, $tautan, $tahan);
        }

        // 5. Syarat lolos tambahan
        if ($hasil === ModerasiOtomatis::LOLOS && ! $this->pernahDisetujui($subjek)) {
            $tahan('Kiriman pertama anggota ini, ditinjau pengurus dulu');
        }

        $catatan = ModerasiOtomatis::create([
            'subjek_tipe' => self::tipe($subjek),
            'subjek_id' => $subjek->id,
            'hasil' => $hasil,
            'mode' => $mode,
            'ringkasan' => mb_substr($alasan === [] ? 'Semua pemeriksaan bersih'.($ai ? ': '.$ai['alasan'] : '') : implode('; ', array_unique($alasan)), 0, 300),
            'rincian' => [
                'aturan' => $temuanTeks,
                'tautan' => array_map(fn ($t) => ['teks' => mb_substr($t['teks'], 0, 300)] + $t, $tautan),
                'safe_browsing' => $sb,
                'ai' => $ai,
            ],
            'pakai_ai' => $ai !== null,
            'created_at' => now(),
        ]);

        return $catatan;
    }

    /** Hanya mode Otomatis yang mengubah status; mode Saran cukup memberi label untuk pengurus. */
    public function terapkan(Karya|Artikel $subjek, ModerasiOtomatis $hasil): void
    {
        if ($this->kunci->mode() !== 'otomatis' || $subjek->fresh()?->status !== 'menunggu') {
            return;
        }
        match ($hasil->hasil) {
            ModerasiOtomatis::LOLOS => $this->setujui($subjek, otomatis: true),
            ModerasiOtomatis::TOLAK => $this->tolak($subjek, 'Ditolak otomatis: '.$hasil->ringkasan, otomatis: true),
            default => null,
        };
    }

    public function setujui(Karya|Artikel $subjek, bool $otomatis = false): void
    {
        $data = ['oleh' => $otomatis ? 'moderasi otomatis' : 'pengurus'];
        if ($subjek instanceof Karya) {
            $subjek->forceFill(['status' => Karya::TAYANG, 'catatan_moderasi' => null])->save();
            Audit::catat('karya.setujui', $subjek, ['judul' => $subjek->judul] + $data);
            $subjek->pembuat?->notify(new Pemberitahuan('Karyamu tayang: '.$subjek->judul, ['Karyamu sudah disetujui dan tampil di etalase komunitas.'], $subjek->url(), 'Lihat karya'));

            return;
        }
        $subjek->forceFill(['status' => Artikel::TERBIT, 'terbit_at' => $subjek->terbit_at ?? now(), 'catatan_moderasi' => null])->save();
        Audit::catat('blog.setujui', $subjek, ['judul' => $subjek->judul] + $data);
        $subjek->penulis?->notify(new Pemberitahuan('Tulisanmu terbit: '.$subjek->judul, ['Terima kasih sudah berbagi. Tulisanmu sudah tayang di blog komunitas.'], $subjek->url(), 'Baca tulisan'));
    }

    public function tolak(Karya|Artikel $subjek, string $catatan, bool $otomatis = false): void
    {
        $data = ['catatan' => $catatan, 'oleh' => $otomatis ? 'moderasi otomatis' : 'pengurus'];
        $baris = $otomatis ? 'Catatan pemeriksaan otomatis: '.$catatan : 'Catatan pengurus: '.$catatan;
        if ($subjek instanceof Karya) {
            $subjek->forceFill(['status' => Karya::DITOLAK, 'catatan_moderasi' => $catatan])->save();
            Audit::catat('karya.tolak', $subjek, $data);
            $subjek->pembuat?->notify(new Pemberitahuan('Karyamu perlu diperbaiki: '.$subjek->judul, [$baris, 'Perbaiki lalu simpan ulang agar ditinjau lagi.'], route('saya.karya.edit', $subjek), 'Perbaiki karya'));

            return;
        }
        $subjek->forceFill(['status' => Artikel::DITOLAK, 'catatan_moderasi' => $catatan])->save();
        Audit::catat('blog.tolak', $subjek, $data);
        $subjek->penulis?->notify(new Pemberitahuan('Tulisanmu perlu diperbaiki: '.$subjek->judul, [$baris], route('saya.tulisan.edit', $subjek), 'Perbaiki tulisan'));
    }

    /** Sisa jatah pemeriksaan AI hari ini. */
    public function sisaKuota(): int
    {
        return max(0, (int) config('moderasi.batas_harian') - ModerasiOtomatis::where('pakai_ai', true)->where('created_at', '>=', now()->startOfDay())->count());
    }

    /** @param list<array<string, mixed>> $tautan */
    private function nilaiAi(Karya|Artikel $subjek, string $isi, array $tautan, Closure $tahan): ?array
    {
        $penilai = $this->penilaiAi();
        if (! $penilai) {
            $tahan('Kunci AI belum dipasang');

            return null;
        }
        if ($this->sisaKuota() <= 0) {
            $tahan('Jatah pemeriksaan AI hari ini habis');

            return null;
        }
        $foto = $subjek instanceof Karya ? $subjek->foto : $subjek->foto_sampul;
        try {
            $ai = $penilai->nilai([
                'jenis' => $subjek instanceof Karya ? 'karya' : 'tulisan blog',
                'judul' => $subjek->judul,
                'ringkasan' => $subjek->ringkasan,
                'isi' => mb_substr($isi, 0, 6000),
                'tautan' => array_map(fn ($t) => [
                    'awal' => $t['awal'], 'akhir' => $t['akhir'], 'rantai' => $t['langkah'], 'http' => $t['status'], 'jenis' => $t['jenis'],
                    'galat' => $t['galat'], 'judul_halaman' => $t['judul'], 'cuplikan_halaman' => mb_substr($t['teks'], 0, 1500),
                ], $tautan),
            ], $foto && preg_match('#^/foto/unggahan/[a-z0-9-]+\.webp$#', $foto) ? public_path(ltrim($foto, '/')) : null);
        } catch (Throwable $e) {
            report($e);
            $tahan('Pemeriksaan AI gagal');

            return null;
        }
        if ($ai['upaya_perintah']) {
            $tahan('AI menemukan upaya memerintah moderator');
        }
        if ($ai['putusan'] !== 'aman' || $ai['yakin'] < (float) config('moderasi.yakin_minimal') || array_diff($ai['kategori'], ['aman']) !== []) {
            $tahan('AI: '.$ai['putusan'].' ('.round($ai['yakin'] * 100).'%) '.$ai['alasan']);
        }

        return $ai;
    }

    /** Spammer biasanya akun baru: lolos otomatis hanya bagi anggota yang pernah disetujui manusia. */
    private function pernahDisetujui(Karya|Artikel $subjek): bool
    {
        $karya = Karya::where('user_id', $subjek->user_id)->where('status', Karya::TAYANG);
        $artikel = Artikel::where('user_id', $subjek->user_id)->where('status', Artikel::TERBIT);
        $subjek instanceof Karya ? $karya->whereKeyNot($subjek->id) : $artikel->whereKeyNot($subjek->id);

        return $karya->exists() || $artikel->exists();
    }

    private function safeBrowsing(): ?SafeBrowsing
    {
        if ($this->buatSafeBrowsing) {
            return ($this->buatSafeBrowsing)();
        }
        $k = $this->kunci->ambil(KunciModerasi::SAFE_BROWSING);

        return $k ? new SafeBrowsing($k) : null;
    }

    private function penilaiAi(): ?PenilaiAi
    {
        if ($this->buatAi) {
            return ($this->buatAi)();
        }
        $k = $this->kunci->ambil(KunciModerasi::ANTHROPIC);

        return $k ? new PenilaiAi($k, (string) config('moderasi.model')) : null;
    }
}
