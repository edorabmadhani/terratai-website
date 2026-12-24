<?php

namespace App\Api;

use App\Support\Audit;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/**
 * Menjalankan satu aksi untuk REST maupun MCP: cek izin token + Gate, validasi parameter,
 * lalu panggil pembaca data atau controller panel yang sama dengan halaman pengurus.
 */
class Pelaksana
{
    /** @return array{data: mixed, pesan: ?string} */
    public function jalankan(string $nama, array $input, Konteks $k): array
    {
        $aksi = Katalog::cari($nama) ?? throw new GalatApi('aksi_tidak_ada', "Aksi \"{$nama}\" tidak dikenal. Lihat daftar di GET /api/v1.", 404);

        if (! $k->token->boleh($aksi->izinDibutuhkan())) {
            throw new GalatApi('izin_token', "Token ini tidak punya izin \"{$aksi->izinDibutuhkan()}\" (atau perannya tidak lagi berhak).", 403);
        }
        if (! Gate::forUser($k->user)->allows($aksi->gate)) {
            throw new GalatApi('tidak_berhak', 'Peranmu tidak berhak menjalankan aksi ini.', 403);
        }

        $p = $this->validasi($aksi, $input);
        $model = $this->muatModel($aksi, $p);

        if ($aksi->jenis === 'baca') {
            return ['data' => ($aksi->baca)($p, $k, $model), 'pesan' => null];
        }

        return $this->ubah($aksi, $p, $model, $k);
    }

    /** Hanya parameter yang didefinisikan yang diteruskan; sisanya dibuang. */
    private function validasi(Aksi $aksi, array $input): array
    {
        $aturan = [];
        foreach ($aksi->semuaParam() as $nama => [$tipe, $wajib, , $pilihan]) {
            $aturan[$nama] = array_values(array_filter([
                $wajib ? 'required' : 'nullable',
                match ($tipe) {
                    'integer' => 'integer', 'boolean' => 'boolean', 'number' => 'numeric', default => 'string'
                },
                $nama === 'alasan_api' ? 'min:5' : null,
                $tipe === 'string' ? 'max:'.($nama === 'alasan_api' ? 300 : 30000) : null,
                $pilihan ? 'in:'.implode(',', $pilihan) : null,
            ]));
        }
        $v = Validator::make($input, $aturan);
        if ($v->fails()) {
            throw new GalatApi('parameter_tidak_valid', $v->errors()->first(), 422, $v->errors()->toArray());
        }

        return array_intersect_key($input, $aturan);
    }

    private function muatModel(Aksi $aksi, array $p): array
    {
        $model = [];
        foreach ($aksi->model as $param => [$kelas, $argumen]) {
            try {
                $model[$argumen] = $kelas::findOrFail($p[$param] ?? 0);
            } catch (ModelNotFoundException) {
                throw new GalatApi('tidak_ditemukan', class_basename($kelas)." dengan id {$p[$param]} tidak ditemukan.", 404);
            }
        }

        return $model;
    }

    private function ubah(Aksi $aksi, array $p, array $model, Konteks $k): array
    {
        $isian = $aksi->isiAwal ? ($aksi->isiAwal)($p, $model) : $p;
        unset($isian['alasan_api']);
        foreach (array_keys($aksi->param) as $nama) {
            if (isset($aksi->model[$nama]) || isset($aksi->skalar[$nama])) {
                unset($isian[$nama]);
            }
        }

        /** @var Request $request */
        $request = app('request');
        $inputAsli = $request->all();
        $request->replace($isian);
        // Sesi sementara di memori: controller panel memakai back()->with()/withErrors()
        $sesi = app('session')->driver('array');
        $sesi->flush();
        $request->setLaravelSession($sesi);
        app('redirect')->setSession($sesi);

        try {
            [$kelas, $metode] = $aksi->controller;
            $argumen = $model + collect($aksi->skalar)->mapWithKeys(fn ($arg, $param) => [$arg => $p[$param] ?? null])->all();
            $respons = app()->call([app($kelas), $metode], $argumen);
        } catch (ValidationException $e) {
            throw new GalatApi('validasi', collect($e->errors())->flatten()->first() ?? 'Data tidak valid.', 422, $e->errors());
        } catch (AuthorizationException $e) {
            throw new GalatApi('tidak_berhak', $e->getMessage() ?: 'Tidak berhak.', 403);
        } catch (HttpExceptionInterface $e) {
            throw new GalatApi('ditolak', $e->getMessage() ?: 'Permintaan ditolak.', $e->getStatusCode() === 404 ? 404 : 422);
        } finally {
            $request->replace($inputAsli);
        }

        $galat = $sesi->get('errors');
        if ($galat && $galat->any()) {
            throw new GalatApi('ditolak', $galat->first(), 422, $galat->getBag('default')->toArray());
        }

        Audit::catat('api.'.$aksi->nama, null, array_filter([
            'alasan' => $p['alasan_api'] ?? null,
            'id' => collect($model)->map(fn ($m) => $m->getKey())->all() ?: null,
        ]));

        $idBaru = $respons instanceof RedirectResponse ? $this->idDariTujuan($respons->getTargetUrl()) : null;

        return [
            'data' => $aksi->hasil ? ($aksi->hasil)($model, $idBaru, $k) : null,
            'pesan' => $sesi->get('status') ?? 'Selesai.',
        ];
    }

    /** Ambil id model dari URL tujuan redirect (mis. /admin/acara/12/edit setelah membuat acara). */
    private function idDariTujuan(string $url): ?string
    {
        try {
            $rute = app('router')->getRoutes()->match(Request::create($url));
        } catch (Throwable) {
            return null;
        }
        $nilai = collect($rute->parameters())->first();

        return is_scalar($nilai) ? (string) $nilai : null;
    }
}
