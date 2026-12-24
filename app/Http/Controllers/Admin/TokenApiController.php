<?php

namespace App\Http\Controllers\Admin;

use App\Api\Izin;
use App\Http\Controllers\Controller;
use App\Models\TokenApi;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Token API/MCP pribadi. Setiap pengurus mengelola tokennya sendiri; superadmin melihat & bisa mencabut semua. */
class TokenApiController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();

        return view('admin.token-api', [
            'milikku' => $user->hasMany(TokenApi::class, 'user_id')->latest()->get(),
            'semua' => Gate::allows('lihat-audit') ? TokenApi::with('pemilik')->where('user_id', '!=', $user->id)->latest()->get() : collect(),
            'izin' => Izin::untuk($user),
            'tokenBaru' => null,
        ]);
    }

    public function store(Request $request): View|RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:60'],
            'izin' => ['required', 'array', 'min:1'],
            'izin.*' => [Rule::in(array_keys(Izin::untuk($user)))],
            'masa' => ['required', Rule::in(array_keys(TokenApi::MASA_BERLAKU))],
        ], ['izin.required' => 'Centang minimal satu izin.', 'izin.*.in' => 'Ada izin yang tidak sesuai peranmu.'], ['nama' => 'nama token', 'masa' => 'masa berlaku']);

        $aktif = $user->hasMany(TokenApi::class, 'user_id')->whereNull('dicabut_at')->where('kedaluwarsa_at', '>', now())->count();
        if ($aktif >= TokenApi::MAKS_PER_PENGGUNA) {
            return back()->withErrors(['nama' => 'Maksimal '.TokenApi::MAKS_PER_PENGGUNA.' token aktif. Cabut token yang tidak dipakai dulu.']);
        }

        [$token, $teks] = TokenApi::terbitkan($user, $data['nama'], $data['izin'], (int) $data['masa']);
        Audit::catat('token_api.buat', $token, ['nama' => $token->nama, 'izin' => $token->izin, 'hari' => (int) $data['masa']]);

        // Teks token langsung dirender di respons ini (no-store), tidak pernah disimpan di database atau sesi
        session()->now('status', 'Token dibuat. Salin sekarang: token tidak akan ditampilkan lagi.');

        return $this->index($request)->with('tokenBaru', $teks);
    }

    public function destroy(TokenApi $token): RedirectResponse
    {
        Gate::authorize('cabut-token', $token);
        if (! $token->dicabut_at) {
            $token->forceFill(['dicabut_at' => now()])->save();
            Audit::catat('token_api.cabut', $token, ['nama' => $token->nama, 'pemilik' => $token->user_id]);
        }

        return back()->with('status', "Token \"{$token->nama}\" dicabut.");
    }
}
