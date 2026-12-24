<?php

namespace App\Http\Controllers;

use App\Models\PermintaanKemitraan;
use App\Models\User;
use App\Notifications\Pemberitahuan;
use App\Support\Survei;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Form publik pengajuan kemitraan. Pengganti tombol "Hubungi pengurus" (tidak bergantung email/IG diisi).
 * Anti-spam: honeypot + jebakan waktu (bot mengisi < 3 detik) + batas laju per IP. Bot dibalas "sukses" palsu.
 */
class KemitraanController extends Controller
{
    private const MIN_DETIK = 3;

    public function form(): View
    {
        return view('kemitraan', ['jejak' => Crypt::encryptString((string) now()->timestamp)]);
    }

    public function kirim(Request $request): RedirectResponse
    {
        if ($this->mencurigakan($request)) {
            // Jangan beri tahu bot bahwa ia tertangkap
            return redirect()->route('kemitraan')->with('terkirim', true);
        }

        $wa = $request->input('wa');
        // Bukan teks (mis. wa[]=…) dibiarkan apa adanya agar ditolak validasi, bukan 500 di normalWa
        $request->merge(['wa' => is_string($wa) ? (filled($wa) ? Survei::normalWa($wa) : null) : $wa]);
        $data = $request->validate([
            'nama' => ['required', 'string', 'min:2', 'max:100'],
            'lembaga' => ['required', 'string', 'min:2', 'max:150'],
            'jenis_lembaga' => ['required', Rule::in(PermintaanKemitraan::JENIS_LEMBAGA)],
            'email' => ['required', 'email:rfc', 'max:150'],
            'wa' => ['nullable', 'regex:/^628[0-9]{7,12}$/'],
            'kebutuhan' => ['required', 'array', 'min:1'],
            'kebutuhan.*' => [Rule::in(array_keys(PermintaanKemitraan::KEBUTUHAN))],
            'pesan' => ['required', 'string', 'min:20', 'max:2000'],
            'setuju' => ['accepted'],
        ], [
            'wa.regex' => 'Format nomor WhatsApp belum benar. Contoh: 081234567890.',
            'kebutuhan.required' => 'Pilih minimal satu bentuk kerja sama.',
            'setuju.accepted' => 'Centang persetujuan agar pengurus boleh menghubungimu.',
        ], ['nama' => 'nama', 'lembaga' => 'nama lembaga', 'jenis_lembaga' => 'jenis lembaga', 'kebutuhan' => 'bentuk kerja sama', 'pesan' => 'pesan']);

        $permintaan = new PermintaanKemitraan(collect($data)->except('setuju')->all());
        $permintaan->ip = $request->ip();
        $permintaan->save();

        $penerima = User::query()->aktif()->whereIn('peran', [User::PENGURUS, User::ADMIN, User::SUPERADMIN])->get()
            // Admin + pemegang jabatan yang berhak (Ketua, divisi Kemitraan); pengurus lama tanpa jabatan tidak ikut dikirimi
            ->filter(fn (User $u) => $u->tingkat() >= 3 || ($u->jabatanBerlaku() !== null && $u->can('kelola-kemitraan')));
        Notification::send($penerima, new Pemberitahuan(
            'Pengajuan kemitraan baru: '.$permintaan->lembaga,
            [
                $permintaan->nama.' dari '.$permintaan->lembaga.' ('.$permintaan->jenis_lembaga.') mengajukan kerja sama.',
                'Bentuk: '.implode(', ', $permintaan->kebutuhanLabel()).'.',
            ],
            route('admin.kemitraan.index'), 'Lihat pengajuan',
        ));

        return redirect()->route('kemitraan')->with('terkirim', true);
    }

    private function mencurigakan(Request $request): bool
    {
        if (filled($request->input('situs_web'))) {
            return true; // honeypot: bidang tersembunyi yang hanya diisi bot
        }
        try {
            $jejak = $request->input('jejak');
            $mulai = (int) Crypt::decryptString(is_string($jejak) ? $jejak : '');
        } catch (DecryptException) {
            return true;
        }

        return now()->timestamp - $mulai < self::MIN_DETIK;
    }
}
