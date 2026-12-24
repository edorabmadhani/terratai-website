<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\Voting;
use App\Models\VotingOpsi;
use App\Services\PemrosesFoto;
use App\Support\Audit;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

/**
 * Kelola voting (pengurus ke atas). Pilihan jawaban (label dan gambarnya) terkunci begitu ada yang memilih.
 * Pilihan datang sebagai baris form `opsi[i][label|id|gambar|hapus_gambar]`, atau teks satu-per-baris (API).
 */
class VotingController extends Controller
{
    public function index(): View
    {
        return view('admin.voting.index', [
            'daftar' => Voting::query()->with('opsi')->withCount('pemilih')->latest()->paginate(20),
            'jumlahAnggota' => User::query()->aktif()->count(),
        ]);
    }

    public function create(): View
    {
        return view('admin.voting.form', ['voting' => new Voting(['jenis' => 'satu', 'tampil_hasil' => 'setelah_memilih', 'mulai_at' => now(), 'selesai_at' => now()->addWeek()->setTime(21, 0)]), 'terkunci' => false]);
    }

    public function store(Request $request, PemrosesFoto $foto): RedirectResponse
    {
        [$data, $baris] = $this->validasi($request, null);
        $baru = [];
        try {
            // Simpan semua gambar DULU; bila ada yang gagal, berkas yang sudah tertulis dibuang lagi
            $sampul = $request->hasFile('gambar') ? $baru[] = $foto->simpan($request->file('gambar')) : null;
            foreach ($baris as $i => $b) {
                $baris[$i]['gambar'] = $b['berkas'] ? $baru[] = $foto->simpan($b['berkas'], 1000) : null;
            }
        } catch (RuntimeException $e) {
            array_map($foto->hapus(...), $baru);

            return back()->withInput()->withErrors(['gambar' => $e->getMessage()]);
        }
        try {
            $voting = DB::transaction(function () use ($request, $data, $baris, $sampul) {
                $voting = new Voting(collect($data)->except('opsi', 'aksi', 'gambar', 'hapus_gambar')->all());
                $voting->forceFill([
                    'slug' => Slug::unik(Voting::class, $data['judul']), 'gambar' => $sampul,
                    'status' => $data['aksi'] === 'terbit' ? Voting::TERBIT : Voting::DRAF, 'dibuat_oleh' => $request->user()->id,
                ])->save();
                foreach ($baris as $i => $b) {
                    $voting->opsi()->create(['label' => $b['label'], 'gambar' => $b['gambar'], 'urutan' => $i]);
                }

                return $voting;
            });
        } catch (Throwable $e) {
            array_map($foto->hapus(...), $baru);
            throw $e;
        }
        Audit::catat('voting.buat', $voting, ['status' => $voting->status]);

        return redirect()->route('admin.voting.edit', $voting)->with('status', $voting->status === Voting::TERBIT ? 'Voting terbit.' : 'Draf voting tersimpan.');
    }

    public function edit(Voting $voting): View
    {
        $voting->load('opsi')->loadCount('pemilih');

        return view('admin.voting.form', [
            'voting' => $voting,
            'terkunci' => $voting->pemilih_count > 0,
            'jumlahAnggota' => User::query()->aktif()->count(),
            'pemilih' => $voting->pemilih()->with('user:id,nama,username')->latest()->get(),
            'suaraPerOpsi' => $voting->rahasia ? collect() : $voting->suara()->with('user:id,nama')->get()->groupBy('opsi_id'),
        ]);
    }

    public function update(Request $request, Voting $voting, PemrosesFoto $foto): RedirectResponse
    {
        $terkunci = $voting->pemilih()->exists();
        [$data, $baris] = $this->validasi($request, $voting, $terkunci);
        $baru = [];
        $buang = [];
        try {
            $sampul = $request->hasFile('gambar') ? $baru[] = $foto->simpan($request->file('gambar')) : null;
            foreach ($baris as $i => $b) {
                $baris[$i]['gambar_baru'] = $b['berkas'] ? $baru[] = $foto->simpan($b['berkas'], 1000) : null;
            }
        } catch (RuntimeException $e) {
            array_map($foto->hapus(...), $baru);

            return back()->withInput()->withErrors(['gambar' => $e->getMessage()]);
        }
        try {
            DB::transaction(function () use ($voting, $data, $baris, $terkunci, $sampul, &$buang) {
                // Kunci voting (sama seperti LayananVoting::pilih), lalu cek ulang: suara yang masuk setelah
                // pengecekan di atas tidak boleh menunjuk pilihan jawaban yang akan diubah atau dihapus.
                Voting::whereKey($voting->id)->lockForUpdate()->firstOrFail();
                if (! $terkunci && $voting->pemilih()->exists()) {
                    throw ValidationException::withMessages(['opsi' => 'Baru saja ada anggota yang memilih, jadi pilihan jawaban kini terkunci. Muat ulang halaman lalu simpan lagi.']);
                }
                // Setelah ada suara: jawaban, jenis, dan sifat rahasia tidak boleh berubah (hasil jadi tidak sah)
                $voting->fill(collect($data)->except($terkunci ? ['opsi', 'aksi', 'gambar', 'hapus_gambar', 'jenis', 'maks_pilihan', 'rahasia', 'mulai_at'] : ['opsi', 'aksi', 'gambar', 'hapus_gambar'])->all());
                $voting->status = $data['aksi'] === 'terbit' ? Voting::TERBIT : ($terkunci ? $voting->status : Voting::DRAF);
                if ($sampul || $data['hapus_gambar']) {
                    $buang[] = $voting->gambar;
                    $voting->gambar = $sampul;
                }
                $voting->save();
                if (! $terkunci) {
                    $buang = [...$buang, ...$this->simpanOpsi($voting, $baris)];
                }
            });
        } catch (Throwable $e) {
            array_map($foto->hapus(...), $baru);
            throw $e;
        }
        // Gambar lama dihapus SETELAH data tersimpan
        array_map($foto->hapus(...), array_filter($buang));
        Audit::catat('voting.ubah', $voting);

        return back()->with('status', 'Voting disimpan.');
    }

    /**
     * Samakan pilihan tersimpan dengan baris form. Baris dicocokkan lewat id dulu, lalu lewat label (masukan API berupa
     * teks) agar gambarnya tetap. Hanya dipanggil saat belum ada suara. @return list<string|null> gambar yang tidak dipakai lagi
     */
    private function simpanOpsi(Voting $voting, array $baris): array
    {
        $sisa = $voting->opsi()->get()->keyBy('id');
        $cocok = [];
        foreach ($baris as $i => $b) {
            if ($b['id'] && $sisa->has($b['id'])) {
                $cocok[$i] = $sisa->pull($b['id']);
            }
        }
        foreach ($baris as $i => $b) {
            if (! isset($cocok[$i]) && ($sama = $sisa->first(fn (VotingOpsi $o) => mb_strtolower($o->label) === mb_strtolower($b['label'])))) {
                $cocok[$i] = $sisa->pull($sama->id);
            }
        }
        $buang = [];
        foreach ($baris as $i => $b) {
            $opsi = $cocok[$i] ?? new VotingOpsi(['voting_id' => $voting->id]);
            if ($b['gambar_baru'] || $b['hapus_gambar']) {
                $buang[] = $opsi->gambar;
                $opsi->gambar = $b['gambar_baru'];
            }
            $opsi->fill(['label' => $b['label'], 'urutan' => $i])->save();
        }
        foreach ($sisa as $opsi) {
            $buang[] = $opsi->gambar;
            $opsi->delete();
        }

        return $buang;
    }

    public function tutup(Voting $voting): RedirectResponse
    {
        abort_unless($voting->dibuka(), 422, 'Voting ini tidak sedang dibuka.');
        $voting->update(['selesai_at' => now()]);
        Audit::catat('voting.tutup', $voting, ['pemilih' => $voting->pemilih()->count()]);

        return back()->with('status', 'Voting ditutup. Hasil kini terlihat oleh anggota.');
    }

    public function destroy(Voting $voting, PemrosesFoto $foto): RedirectResponse
    {
        $gambar = [$voting->gambar, ...$voting->opsi()->pluck('gambar')->all()];
        $voting->delete();
        Audit::catat('voting.hapus', $voting);
        // Voting dihapus lunak, jadi gambarnya tidak ikut terhapus otomatis: hapus berkasnya di sini
        array_map($foto->hapus(...), array_filter($gambar));

        return redirect()->route('admin.voting.index')->with('status', 'Voting dihapus.');
    }

    /**
     * @return array{0: array<string, mixed>, 1: list<array{label: string, id: ?int, berkas: ?UploadedFile, hapus_gambar: bool}>}
     */
    private function validasi(Request $request, ?Voting $voting, bool $terkunci = false): array
    {
        // Baris form (label + gambar) atau teks satu pilihan per baris (API). Baris kosong tanpa gambar diabaikan;
        // kunci indeks tidak diubah agar tetap cocok dengan berkas opsi.{i}.gambar.
        $masuk = $request->input('opsi');
        $opsi = is_array($masuk)
            ? collect($masuk)->filter(fn ($b) => is_array($b))->map(fn ($b) => [
                'label' => trim((string) ($b['label'] ?? '')),
                'id' => is_numeric($b['id'] ?? null) ? (int) $b['id'] : null,
                'hapus_gambar' => filter_var($b['hapus_gambar'] ?? false, FILTER_VALIDATE_BOOL),
            ])
            : collect(preg_split('/\R/', is_string($masuk) ? $masuk : ''))->map(fn ($l) => ['label' => trim((string) $l), 'id' => null, 'hapus_gambar' => false]);
        $opsi = $opsi->filter(fn ($b, $i) => $b['label'] !== '' || $request->hasFile("opsi.{$i}.gambar"));
        $request->merge(['opsi' => $opsi->all(), 'rahasia' => $request->boolean('rahasia'), 'hapus_gambar' => $request->boolean('hapus_gambar')]);

        $data = $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:140'],
            'deskripsi' => ['nullable', 'string', 'max:3000'],
            'gambar' => ['nullable', ...PemrosesFoto::aturan()],
            'hapus_gambar' => ['boolean'],
            'jenis' => [$terkunci ? 'nullable' : 'required', Rule::in(array_keys(Voting::JENIS))],
            'maks_pilihan' => ['nullable', 'integer', 'min:2', 'max:20'],
            'rahasia' => ['boolean'],
            'tampil_hasil' => ['required', Rule::in(array_keys(Voting::TAMPIL_HASIL))],
            'opsi' => $terkunci ? ['nullable', 'array'] : ['required', 'array', 'min:2', 'max:20'],
            'opsi.*.label' => $terkunci ? ['nullable'] : ['required', 'string', 'max:100', 'distinct:ignore_case'],
            'opsi.*.gambar' => $terkunci ? ['prohibited'] : ['nullable', ...PemrosesFoto::aturan()],
            'mulai_at' => [$terkunci ? 'nullable' : 'required', 'date'],
            // Bandingkan dengan nama bidang / nilai tersimpan, bukan merangkai input ke string aturan
            'selesai_at' => ['required', 'date', $terkunci ? 'after:'.$voting?->mulai_at?->toDateTimeString() : 'after:mulai_at'],
            'aksi' => ['required', Rule::in(['draf', 'terbit'])],
        ], [
            'opsi.required' => 'Isi minimal 2 pilihan jawaban.',
            'opsi.min' => 'Isi minimal 2 pilihan jawaban.',
            'opsi.max' => 'Maksimal 20 pilihan jawaban.',
            'opsi.*.label.required' => 'Pilihan bergambar tetap perlu nama singkat.',
            'opsi.*.label.distinct' => 'Ada pilihan jawaban yang sama.',
            'opsi.*.label.max' => 'Setiap pilihan maksimal 100 karakter.',
            'opsi.*.gambar.prohibited' => 'Gambar pilihan terkunci karena sudah ada yang memilih.',
            'selesai_at.after' => 'Waktu selesai harus setelah waktu mulai.',
        ], ['maks_pilihan' => 'maksimal pilihan', 'tampil_hasil' => 'tampilan hasil', 'mulai_at' => 'waktu mulai', 'selesai_at' => 'waktu selesai', 'opsi.*.gambar' => 'gambar pilihan', 'gambar' => 'gambar sampul']);

        // validate() membuang id/hapus_gambar (tidak punya aturan), jadi baris diambil dari hasil normalisasi
        $baris = $terkunci ? [] : $opsi->map(fn ($b, $i) => $b + ['berkas' => $request->file("opsi.{$i}.gambar")])->values()->all();
        if (! $terkunci && $data['jenis'] === 'banyak' && ($data['maks_pilihan'] ?? 0) > count($baris)) {
            $request->validate(['maks_pilihan' => ['lte:'.count($baris)]], ['maks_pilihan.lte' => 'Maksimal pilihan tidak boleh lebih dari jumlah jawaban.']);
        }
        if (! $terkunci && $data['jenis'] === 'satu') {
            $data['maks_pilihan'] = null;
        }

        return [$data, $baris];
    }
}
