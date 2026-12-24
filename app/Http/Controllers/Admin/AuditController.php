<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LogAudit;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function __invoke(Request $request): View
    {
        $aksi = preg_replace('/[^a-z_.]/', '', (string) $request->query('aksi'));

        return view('admin.audit', [
            'daftar' => LogAudit::with('pelaku')->when($aksi, fn ($q) => $q->where('aksi', 'like', $aksi.'%'))->latest('id')->paginate(50)->withQueryString(),
            'aksi' => $aksi,
        ]);
    }
}
