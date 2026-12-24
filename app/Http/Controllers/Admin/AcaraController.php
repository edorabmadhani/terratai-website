<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Acara;
use App\Models\PemateriAcara;
use App\Models\PendaftaranAcara;
use App\Models\User;
use App\Services\LayananPendaftaran;
use App\Services\PemrosesFoto;
use App\Support\Audit;
use App\Support\Minat;
use App\Support\Slug;
use App\Support\Statistik;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;
use Throwable;

class AcaraController extends Controller
{
    public function index(Request $request): View
    {
        $filter = in_array($request->query('status'), ['mendatang', 'selesai', 'draf', 'batal'], true) ? $request->query('status') : 'mendatang';
        $q = Acara::query()->denganKursi()->withCount(['pendaftaran as daftar_tunggu' => fn ($p) => $p->where('status', 'daftar_tunggu')]);
        $q = match ($filter) {
            'selesai' => $q->where('status', Acara::TERBIT)->where('selesai_at', '<', now())->orderByDesc('mulai_at'),
            'draf' => $q->where('status', Acara::DRAF)->orderBy('mulai_at'),
            'batal' => $q->where('status', Acara::BATAL)->orderByDesc('mulai_at'),
            default => $q->where('status', Acara::TERBIT)->where('selesai_at', '>=', now())->orderBy('mulai_at'),
        };

        return view('admin.acara.index', ['daftar' => $q->paginate(20)->withQueryString(), 'filter' => $filter]);
    }

    public function create(): View
    {
        $acara = new Acara(['format' => 'offline', 'harga' => 0, 'batas_bayar_jam' => 24, 'status' => Acara::DRAF]);

        return view('admin.acara.form', ['acara' => $acara, 'pemateriTeks' => '']);
    }

    public function store(Request $request, PemrosesFoto $foto): RedirectResponse
    {
        $data = $this->validasi($request);
        $acara = new Acara(collect($data)->except('foto', 'hapus_foto', 'pemateri')->all());
        $acara->slug = Slug::unik(Acara::class, $data['judul']);
        try {
            $acara->foto = $request->hasFile('foto') ? $this->simpanFoto($foto, $request) : null;
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['foto' => $e->getMessage()]);
        }
        try {
            DB::transaction(function () use ($acara, $data) {
                $acara->save();
                $this->simpanPemateri($acara, $data['pemateri'] ?? '');
                Audit::catat('acara.buat', $acara, ['judul' => $acara->judul]);
            });
        } catch (Throwable $e) {
            $foto->hapus($acara->foto); // jangan tinggalkan berkas yatim
            throw $e;
        }
        Statistik::lupakanCache();

        return redirect()->route('admin.acara.edit', $acara)->with('status', 'Acara tersimpan.');
    }

    public function edit(Acara $acara): View
    {
        $pemateriTeks = $acara->pemateri->map(fn ($p) => implode(' | ', array_filter([$p->nama, $p->topik, $p->user?->email])))->implode("\n");

        return view('admin.acara.form', ['acara' => $acara, 'pemateriTeks' => $pemateriTeks]);
    }

    public function update(Request $request, Acara $acara, PemrosesFoto $foto, LayananPendaftaran $layanan): RedirectResponse
    {
        // Input file kosong ikut tervalidasi sebagai null: jangan sampai menimpa foto lama
        $data = collect($this->validasi($request, $acara))->except('foto', 'hapus_foto')->all();
        if ($acara->batal()) {
            return back()->withErrors(['status' => 'Acara yang dibatalkan tidak bisa diubah.']);
        }
        $fotoLama = $acara->foto;
        $fotoBaru = null;
        try {
            if ($request->hasFile('foto')) {
                // Simpan yang baru dulu: jika gagal, foto lama tetap ada
                $fotoBaru = $data['foto'] = $this->simpanFoto($foto, $request);
            } elseif ($request->boolean('hapus_foto')) {
                $data['foto'] = null;
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['foto' => $e->getMessage()]);
        }
        try {
            DB::transaction(function () use ($acara, $data, $layanan) {
                $acara->fill(collect($data)->except('pemateri')->all())->save();
                $this->simpanPemateri($acara, $data['pemateri'] ?? '');
                // Kuota dinaikkan → isi kursi baru dari daftar tunggu
                $layanan->naikkanDaftarTunggu(Acara::whereKey($acara->id)->lockForUpdate()->first());
            });
        } catch (Throwable $e) {
            $foto->hapus($fotoBaru); // data kembali ke foto lama: berkas lama tetap utuh
            throw $e;
        }
        // Berkas lama dihapus SETELAH data tersimpan
        if ($fotoLama && $fotoLama !== $acara->foto) {
            $foto->hapus($fotoLama);
        }
        Statistik::lupakanCache();

        return back()->with('status', 'Perubahan tersimpan.');
    }

    public function batal(Request $request, Acara $acara, LayananPendaftaran $layanan): RedirectResponse
    {
        $alasan = $request->validate(['alasan' => ['required', 'string', 'min:5', 'max:300']])['alasan'];
        try {
            $layanan->batalkanAcara($acara, $alasan);
        } catch (RuntimeException $e) {
            return back()->withErrors(['alasan' => $e->getMessage()]);
        }

        return redirect()->route('admin.acara.index')->with('status', 'Acara dibatalkan. Peserta sudah dikabari; pembayaran lunas masuk antrean refund.');
    }

    public function destroy(Acara $acara, PemrosesFoto $foto): RedirectResponse
    {
        if ($acara->pendaftaran()->exists()) {
            return back()->withErrors(['hapus' => 'Acara yang sudah punya pendaftar tidak bisa dihapus. Batalkan saja.']);
        }
        Audit::catat('acara.hapus', $acara, ['judul' => $acara->judul]);
        // Acara dihapus lunak, jadi foto kegiatan tidak ikut terhapus otomatis: hapus berkasnya di sini
        foreach ($acara->dokumentasi as $f) {
            $foto->hapus($f->path);
            $f->delete();
        }
        $acara->delete();
        Statistik::lupakanCache();

        return redirect()->route('admin.acara.index')->with('status', 'Acara dihapus.');
    }

    private function validasi(Request $request, ?Acara $acara = null): array
    {
        $data = $request->validate([
            'judul' => ['required', 'string', 'min:5', 'max:120'],
            'ringkasan' => ['required', 'string', 'min:30', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'mulai_at' => ['required', 'date', $acara ? 'nullable' : 'after:now'],
            'selesai_at' => ['required', 'date', 'after:mulai_at'],
            'format' => ['required', Rule::in(array_keys(Acara::FORMAT))],
            'lokasi' => ['nullable', 'required_unless:format,online', 'string', 'max:200'],
            'peta_url' => ['nullable', 'url:https', 'max:500'],
            'tautan_online' => ['nullable', 'required_unless:format,offline', 'url:https', 'max:500'],
            'kuota' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'harga' => ['required', 'integer', 'min:0', 'max:50000000'],
            'batas_bayar_jam' => ['required', 'integer', 'min:1', 'max:168'],
            'batas_refund_at' => ['nullable', 'date', 'before:mulai_at'],
            'sertifikat_aktif' => ['boolean'],
            'kategori' => ['nullable', Rule::in(Minat::slug())],
            'level' => ['nullable', Rule::in(array_keys(Minat::LEVEL))],
            'program_id' => ['nullable', 'integer', Rule::exists('program', 'id')->whereNull('deleted_at')],
            'status' => ['required', Rule::in([Acara::DRAF, Acara::TERBIT])],
            'foto' => ['nullable', ...PemrosesFoto::aturan()],
            'hapus_foto' => ['nullable', 'boolean'],
            'pemateri' => ['nullable', 'string', 'max:2000'],
        ], [
            'mulai_at.after' => 'Waktu mulai harus di masa depan.',
            'selesai_at.after' => 'Waktu selesai harus setelah waktu mulai.',
            'lokasi.required_unless' => 'Isi lokasi untuk acara offline/hybrid.',
            'tautan_online.required_unless' => 'Isi tautan Zoom/Meet untuk acara online/hybrid.',
            'batas_refund_at.before' => 'Batas refund harus sebelum acara dimulai.',
        ]);
        $data['sertifikat_aktif'] = $request->boolean('sertifikat_aktif');
        if ($acara && $data['status'] === Acara::DRAF && $acara->status !== Acara::DRAF && $acara->pendaftaran()->whereIn('status', PendaftaranAcara::AKTIF)->exists()) {
            throw ValidationException::withMessages(['status' => 'Acara sudah punya pendaftar, tidak bisa dijadikan draf. Batalkan acara jika perlu.']);
        }
        // Harga tidak boleh berubah setelah ada tagihan (nominal unik & pembukuan mengacu ke harga lama)
        if ($acara && $acara->harga !== (int) $data['harga'] && $acara->pendaftaran()->whereHas('semuaPembayaran')->exists()) {
            throw ValidationException::withMessages(['harga' => 'Harga tidak bisa diubah karena sudah ada tagihan. Buat acara baru jika perlu.']);
        }

        return $data;
    }

    /** Poster/foto acara: transparansi PNG dipertahankan, plus og:image (poster utuh) dan mini untuk kartu. */
    private function simpanFoto(PemrosesFoto $foto, Request $request): string
    {
        return $foto->simpan($request->file('foto'), transparan: true, og: true, mini: true);
    }

    /** Satu baris per pemateri: "Nama | Topik | email anggota (opsional)". */
    private function simpanPemateri(Acara $acara, string $teks): void
    {
        $lama = $acara->pemateri()->get()->keyBy(fn ($p) => mb_strtolower($p->nama));
        $dipakai = [];
        foreach (array_values(array_filter(array_map('trim', explode("\n", $teks)))) as $i => $baris) {
            [$nama, $topik, $email] = array_pad(array_map('trim', explode('|', $baris)), 3, null);
            if (! $nama) {
                continue;
            }
            $userId = $email ? User::where('email', strtolower($email))->value('id') : null;
            // Pemateri yang sama dipertahankan (sertifikat pemateri merujuk barisnya)
            $p = $lama->get(mb_strtolower($nama)) ?? new PemateriAcara(['acara_id' => $acara->id]);
            $p->fill(['nama' => mb_substr($nama, 0, 100), 'topik' => $topik ? mb_substr($topik, 0, 160) : null, 'user_id' => $userId, 'urutan' => $i])->save();
            $dipakai[] = $p->id;
        }
        $acara->pemateri()->whereNotIn('id', $dipakai)->delete();
    }
}
