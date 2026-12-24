<?php

namespace App\Services;

use App\Models\Acara;
use App\Models\PendaftaranAcara;
use App\Models\SiaranEmail;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Audit;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use RuntimeException;

/**
 * Satu-satunya jalur email tulisan pengurus (panel & MCP). Penjaga:
 *  - Penerima selalu akun aktif (profil lengkap, tidak diblokir). Siaran ke semua anggota melewati yang berhenti berlangganan.
 *  - Tautan hanya ke domain situs sendiri (token MCP yang bocor tidak bisa dipakai menyebar tautan phishing).
 *  - Batas per 24 jam agar anggota tidak dibanjiri dan Stackmail tidak memutus koneksi.
 *  - Lewat antrean + limiter `email` (Pemberitahuan); dicatat di siaran_email dan log audit.
 */
class LayananSiaran
{
    /** Batas per 24 jam: semua (seluruh situs), acara (per acara), anggota & uji (per pengirim). */
    public const BATAS = [SiaranEmail::SEMUA => 2, SiaranEmail::ACARA => 3, SiaranEmail::ANGGOTA => 20, SiaranEmail::UJI => 10];

    /** @return Collection<int, User> */
    public function penerima(string $sasaran, User $pengirim, ?User $anggota = null, ?Acara $acara = null, string $statusPeserta = 'terdaftar'): Collection
    {
        return match ($sasaran) {
            SiaranEmail::UJI => collect([$pengirim]),
            SiaranEmail::ANGGOTA => User::aktif()->whereKey($anggota?->id ?? 0)->get(),
            SiaranEmail::SEMUA => User::aktif()->whereNull('tolak_siaran_at')->orderBy('id')->get(),
            SiaranEmail::ACARA => User::aktif()->whereIn('id', PendaftaranAcara::query()
                ->where('acara_id', $acara?->id ?? 0)
                ->when($statusPeserta === 'terdaftar', fn ($q) => $q->where('status', PendaftaranAcara::TERDAFTAR))
                ->when($statusPeserta === 'aktif', fn ($q) => $q->whereIn('status', PendaftaranAcara::AKTIF))
                ->when($statusPeserta === 'hadir', fn ($q) => $q->whereNotNull('hadir_at'))
                ->select('user_id'))->orderBy('id')->get(),
            default => collect(),
        };
    }

    /**
     * @param  array{sasaran: string, subjek: string, isi: string, tautan?: ?string, label_tautan?: ?string, status_peserta?: ?string}  $data
     */
    public function kirim(User $pengirim, array $data, ?User $anggota = null, ?Acara $acara = null): SiaranEmail
    {
        $sasaran = $data['sasaran'];
        $status = $sasaran === SiaranEmail::ACARA ? ($data['status_peserta'] ?? 'terdaftar') : null;
        $this->cekTautan($data['isi'].' '.($data['tautan'] ?? ''));
        $this->cekBatas($sasaran, $pengirim, $acara);

        $penerima = $this->penerima($sasaran, $pengirim, $anggota, $acara, (string) $status);
        if ($penerima->isEmpty()) {
            throw new RuntimeException($sasaran === SiaranEmail::ANGGOTA
                ? 'Anggota ini tidak bisa dikirimi email (profil belum lengkap atau diblokir).'
                : 'Tidak ada penerima untuk sasaran ini.');
        }

        $siaran = SiaranEmail::create([
            'sasaran' => $sasaran, 'user_id' => $anggota?->id, 'acara_id' => $acara?->id, 'status_peserta' => $status,
            'subjek' => $data['subjek'], 'isi' => $data['isi'], 'tautan' => $data['tautan'] ?? null,
            'label_tautan' => ($data['tautan'] ?? null) ? (($data['label_tautan'] ?? null) ?: 'Buka') : null,
            'jumlah_penerima' => $penerima->count(), 'dikirim_oleh' => $pengirim->id,
        ]);

        $baris = $this->baris($data['isi'], $sasaran, $acara);
        foreach ($penerima as $user) {
            // Tautan berhenti hanya untuk siaran ke semua anggota; email acara & pribadi tetap diterima
            $berhenti = $sasaran === SiaranEmail::SEMUA ? URL::signedRoute('siaran.berhenti', $user) : null;
            $user->notify(new Pemberitahuan($data['subjek'], $baris, $siaran->tautan, $siaran->label_tautan ?? 'Buka', $berhenti));
        }
        Audit::catat('email.kirim', $siaran, ['sasaran' => $sasaran, 'penerima' => $penerima->count(), 'subjek' => $data['subjek']]);

        return $siaran;
    }

    /** Paragraf (dipisah baris kosong) jadi baris email; email uji diberi penanda. @return list<string> */
    private function baris(string $isi, string $sasaran, ?Acara $acara): array
    {
        $paragraf = collect(preg_split('/\R\s*\R/', trim($isi)))->map(fn ($p) => trim((string) $p))->filter()->values()->all();
        if ($sasaran === SiaranEmail::UJI) {
            array_unshift($paragraf, '[Email uji: hanya dikirim ke kamu]');
        }
        if ($acara) {
            $paragraf[] = 'Email ini dikirim ke peserta '.$acara->judul.'.';
        }

        return $paragraf;
    }

    /** Semua tautan di isi dan tombol harus ke domain situs ini (termasuk subdomainnya). */
    /**
     * Domain luar yang boleh ditautkan selain domain situs (termasuk subdomainnya), mis. Saluran/grup WhatsApp
     * resmi komunitas. Jaga daftar ini sependek mungkin: tujuannya mencegah token bocor dipakai menyebar phishing.
     */
    public const DOMAIN_LUAR = ['whatsapp.com'];

    /**
     * Alamat luar yang diizinkan per AWALAN URL (bukan seluruh domain): halaman unduhan resmi aplikasi komunitas.
     * Contoh: rilis MultiMuse di GitHub. Seluruh github.com sengaja TIDAK diizinkan (siapa pun bisa membuat repo phishing).
     */
    public const TAUTAN_LUAR = ['https://github.com/edorabma9304/multimuse-releases'];

    public function cekTautan(string $teks): void
    {
        $situs = strtolower((string) parse_url(config('app.url'), PHP_URL_HOST));
        $boleh = [$situs, ...self::DOMAIN_LUAR];
        preg_match_all('#\b(?:https?://|www\.)([^\s/?\#<>()\[\]"\']+)[^\s<>()\[\]"\']*#i', $teks, $m, PREG_SET_ORDER);
        foreach ($m as [$url, $host]) {
            $url = rtrim($url, '.,;:!');
            $host = strtolower(preg_replace('/:\d+$/', '', rtrim($host, '.,;:!')));
            $host = str_starts_with($host, 'www.') ? substr($host, 4) : $host;
            if (collect($boleh)->contains(fn ($d) => $host === $d || str_ends_with($host, '.'.$d))) {
                continue;
            }
            // Awalan harus diikuti akhir URL, "/", "?", atau "#" (multimuse-releases-palsu tetap ditolak)
            if (collect(self::TAUTAN_LUAR)->contains(fn ($awal) => preg_match('#^'.preg_quote($awal, '#').'(?:[/?\#]|$)#i', $url))) {
                continue;
            }
            throw new RuntimeException('Tautan hanya boleh ke '.implode(' atau ', $boleh).' (atau halaman unduhan resmi komunitas)'.". Tautan ke {$host} tidak diizinkan.");
        }
    }

    private function cekBatas(string $sasaran, User $pengirim, ?Acara $acara): void
    {
        $jumlah = SiaranEmail::where('sasaran', $sasaran)->where('created_at', '>=', now()->subDay())
            ->when($sasaran === SiaranEmail::ACARA, fn ($q) => $q->where('acara_id', $acara?->id))
            ->when(in_array($sasaran, [SiaranEmail::ANGGOTA, SiaranEmail::UJI], true), fn ($q) => $q->where('dikirim_oleh', $pengirim->id))
            ->count();
        $batas = self::BATAS[$sasaran] ?? 0;
        if ($jumlah >= $batas) {
            throw new RuntimeException(match ($sasaran) {
                SiaranEmail::SEMUA => "Siaran ke semua anggota maksimal {$batas} kali per 24 jam.",
                SiaranEmail::ACARA => "Email ke peserta acara ini maksimal {$batas} kali per 24 jam.",
                default => "Batas {$batas} email per 24 jam tercapai. Coba lagi besok.",
            });
        }
    }
}
