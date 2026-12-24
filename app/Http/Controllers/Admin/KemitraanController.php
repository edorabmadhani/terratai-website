<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PermintaanKemitraan;
use App\Support\Audit;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class KemitraanController extends Controller
{
    public function index(Request $request): View
    {
        $status = array_key_exists((string) $request->query('status'), PermintaanKemitraan::STATUS) ? $request->query('status') : null;

        return view('admin.kemitraan.index', [
            'daftar' => PermintaanKemitraan::with('penangan')->when($status, fn ($q) => $q->where('status', $status))
                ->orderByRaw("case status when 'baru' then 0 when 'diproses' then 1 else 2 end")->latest()->paginate(20)->withQueryString(),
            'status' => $status,
            'jumlahBaru' => PermintaanKemitraan::where('status', PermintaanKemitraan::BARU)->count(),
        ]);
    }

    public function update(Request $request, PermintaanKemitraan $permintaan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(PermintaanKemitraan::STATUS))],
            'catatan_internal' => ['nullable', 'string', 'max:2000'],
        ]);
        $permintaan->forceFill($data + ['ditangani_oleh' => $request->user()->id])->save();
        Audit::catat('kemitraan.ubah', $permintaan, ['status' => $data['status']]);

        return back()->with('status', 'Pengajuan '.$permintaan->lembaga.' diperbarui.');
    }

    public function destroy(PermintaanKemitraan $permintaan): RedirectResponse
    {
        Audit::catat('kemitraan.hapus', $permintaan, ['lembaga' => $permintaan->lembaga]);
        $permintaan->delete();

        return back()->with('status', 'Pengajuan dihapus.');
    }
}
