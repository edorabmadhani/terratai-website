<?php

namespace App\Http\Controllers\Saya;

use App\Http\Controllers\Controller;
use App\Models\Voting;
use App\Services\LayananVoting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use RuntimeException;

/** Voting untuk anggota (profil lengkap). Tamu tidak bisa melihat apa pun. */
class VotingController extends Controller
{
    public function index(Request $request): View
    {
        $daftar = Voting::query()->tampil()->withCount('pemilih')
            ->withExists(['pemilih as sudah_memilih' => fn ($q) => $q->where('user_id', $request->user()->id)])
            ->orderByDesc('selesai_at')->get();
        [$dibuka, $selesai] = $daftar->partition(fn (Voting $v) => $v->dibuka());

        return view('saya.voting.index', ['dibuka' => $dibuka->sortBy('selesai_at'), 'selesai' => $selesai->take(30)]);
    }

    public function show(Request $request, string $slug): View
    {
        $voting = Voting::query()->tampil()->where('slug', $slug)->with('opsi')->withCount('pemilih')->firstOrFail();
        $sudah = $voting->sudahMemilih($request->user());

        return view('saya.voting.show', [
            'voting' => $voting,
            'sudahMemilih' => $sudah,
            'hasilTerlihat' => $voting->hasilTerlihat($request->user(), $sudah),
            'pilihanSaya' => $sudah && ! $voting->rahasia
                ? $voting->suara()->where('user_id', $request->user()->id)->pluck('opsi_id')->all() : [],
        ]);
    }

    public function pilih(Request $request, string $slug, LayananVoting $layanan): RedirectResponse
    {
        $voting = Voting::query()->tampil()->where('slug', $slug)->firstOrFail();
        $data = $request->validate(['opsi' => ['required', 'array', 'max:20'], 'opsi.*' => ['integer']], ['opsi.required' => 'Pilih jawabanmu dulu.']);
        try {
            $layanan->pilih($voting, $request->user(), $data['opsi']);
        } catch (RuntimeException $e) {
            return back()->withErrors(['opsi' => $e->getMessage()]);
        }

        return redirect()->route('saya.voting.show', $voting->slug)->with('status', 'Terima kasih, suaramu sudah tercatat.');
    }
}
