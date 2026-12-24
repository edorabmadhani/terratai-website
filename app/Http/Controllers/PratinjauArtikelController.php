<?php

namespace App\Http\Controllers;

use App\Models\Acara;
use App\Models\Artikel;
use App\Support\Minat;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Pratinjau tulisan blog dengan tampilan halaman publik, sebelum terbit. Tidak pernah menyimpan apa pun.
 * - form(): isi form yang sedang diketik (belum disimpan), dibuka di tab baru dari form anggota/pengurus.
 * - simpanan(): tulisan tersimpan (draf, menunggu, terjadwal, ditolak) untuk penulisnya atau pengurus.
 * Rute di grup /saya (header.admin: noindex + no-store).
 */
class PratinjauArtikelController extends Controller
{
    public function form(Request $request): View
    {
        $dasar = null;
        if ($request->filled('dari')) {
            $dasar = Artikel::with('penulis', 'acara')->findOrFail((int) $request->query('dari'));
            Gate::authorize('pratinjau-tulisan', $dasar);
        }

        // Aturan longgar (tanpa batas minimal): draf setengah jadi tetap bisa dipratinjau
        $data = $request->validate([
            'judul' => ['required', 'string', 'max:140'],
            'ringkasan' => ['nullable', 'string', 'max:160'],
            'isi' => ['required', 'string', 'max:30000'],
            'kategori' => ['nullable', Rule::in(Minat::slug())],
            'terbit_at' => ['nullable', 'date'],
            'acara_id' => ['nullable', 'integer'],
        ]);

        $artikel = new Artikel(collect($data)->only('judul', 'ringkasan', 'isi', 'kategori')->all());
        $artikel->forceFill([
            'slug' => $dasar?->slug ?? 'pratinjau',
            'status' => $dasar?->status ?? Artikel::DRAF,
            'foto_sampul' => $dasar?->foto_sampul,
            'terbit_at' => isset($data['terbit_at']) ? Carbon::parse($data['terbit_at']) : ($dasar?->terbit_at ?? now()),
        ]);
        $artikel->setRelation('penulis', $dasar?->penulis ?? $request->user());
        // Hanya pengurus yang bisa mengaitkan tulisan dengan acara (form pengurus); anggota memakai kaitan yang sudah ada
        $acara = $request->user()->can('kelola-konten') && ! empty($data['acara_id'])
            ? Acara::query()->tampil()->find($data['acara_id'])
            : $dasar?->acara;
        $artikel->setRelation('acara', $acara);

        return $this->tampil($artikel, $dasar, $request->hasFile('foto_sampul'));
    }

    public function simpanan(Artikel $artikel): View
    {
        Gate::authorize('pratinjau-tulisan', $artikel);
        $artikel->load('penulis', 'acara');

        return $this->tampil($artikel, $artikel, false);
    }

    private function tampil(Artikel $artikel, ?Artikel $tersimpan, bool $fotoBaru): View
    {
        // Draf belum punya tanggal terbit: tampilkan hari ini (hanya di objek ini, tidak disimpan)
        $artikel->terbit_at ??= now();
        $pengguna = request()->user();

        return view('blog.show', [
            'artikel' => $artikel,
            'terkait' => collect(),
            'pratinjau' => [
                'status' => $artikel->statusLabel(),
                'fotoBaru' => $fotoBaru,
                'dariForm' => $tersimpan === null || $artikel !== $tersimpan,
                'urlUbah' => match (true) {
                    $tersimpan === null => null,
                    $pengguna->can('ubah-tulisan', $tersimpan) => route('saya.tulisan.edit', $tersimpan),
                    $pengguna->can('kelola-konten') => route('admin.blog.edit', $tersimpan),
                    default => null,
                },
            ],
        ]);
    }
}
