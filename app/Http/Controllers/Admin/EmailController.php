<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Acara;
use App\Models\SiaranEmail;
use App\Models\User;
use App\Services\LayananSiaran;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use RuntimeException;

/**
 * Kirim email dari pengurus: satu anggota & semua anggota (hak kirim-email), peserta acara (kelola-acara),
 * atau uji ke diri sendiri. Dipakai juga oleh aksi MCP `kirim_email`.
 */
class EmailController extends Controller
{
    public function __construct(private LayananSiaran $layanan) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $sasaran = collect(SiaranEmail::SASARAN)->filter(fn ($_, $kode) => $this->boleh($user, $kode))->all();
        $pilih = (string) $request->query('sasaran', SiaranEmail::UJI);
        $anggota = $request->filled('user_id') ? User::find($request->integer('user_id')) : null;
        $acara = $request->filled('acara_id') ? Acara::find($request->integer('acara_id')) : null;

        return view('admin.email.index', [
            'sasaran' => $sasaran,
            'pilih' => array_key_exists($pilih, $sasaran) ? $pilih : array_key_first($sasaran),
            'anggota' => $anggota,
            'acara' => $acara,
            'daftarAcara' => $user->can('kelola-acara') ? Acara::query()->latest('mulai_at')->limit(30)->get(['id', 'judul', 'mulai_at']) : collect(),
            'jumlahSemua' => $this->layanan->penerima(SiaranEmail::SEMUA, $user)->count(),
            'riwayat' => SiaranEmail::with(['penerima:id,nama', 'acara:id,judul', 'pengirim:id,nama'])->latest()->limit(30)->get(),
        ]);
    }

    public function kirim(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'sasaran' => ['required', Rule::in(array_keys(SiaranEmail::SASARAN))],
            'user_id' => ['required_if:sasaran,'.SiaranEmail::ANGGOTA, 'nullable', 'integer'],
            'acara_id' => ['required_if:sasaran,'.SiaranEmail::ACARA, 'nullable', 'integer'],
            'status_peserta' => ['nullable', Rule::in(array_keys(SiaranEmail::STATUS_PESERTA))],
            'subjek' => ['required', 'string', 'min:5', 'max:120'],
            'isi' => ['required', 'string', 'min:20', 'max:5000'],
            'tautan' => ['nullable', 'url:https', 'max:300'],
            'label_tautan' => ['nullable', 'string', 'max:40'],
        ], [
            'user_id.required_if' => 'Pilih anggota tujuan.',
            'acara_id.required_if' => 'Pilih acara.',
            'tautan.url' => 'Tautan harus diawali https://.',
        ], ['subjek' => 'judul email', 'isi' => 'isi email', 'label_tautan' => 'teks tombol']);

        Gate::authorize('kirim-email-ke', $data['sasaran']);
        $anggota = $data['sasaran'] === SiaranEmail::ANGGOTA ? User::findOrFail($data['user_id']) : null;
        $acara = $data['sasaran'] === SiaranEmail::ACARA ? Acara::findOrFail($data['acara_id']) : null;

        try {
            $siaran = $this->layanan->kirim($request->user(), $data, $anggota, $acara);
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['isi' => $e->getMessage()]);
        }

        return redirect()->route('admin.email.index')->with('status', $siaran->sasaran === SiaranEmail::UJI
            ? 'Email uji dikirim ke '.$request->user()->email.'. Cek kotak masuk, lalu kirim ke sasaran sebenarnya.'
            : "Email masuk antrean untuk {$siaran->jumlah_penerima} penerima. Terkirim bertahap (±10 per menit).");
    }

    private function boleh(User $user, string $sasaran): bool
    {
        return Gate::forUser($user)->allows('kirim-email-ke', $sasaran);
    }
}
