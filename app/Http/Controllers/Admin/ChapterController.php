<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Chapter;
use App\Services\LayananChapter;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ChapterController extends Controller
{
    public function index(Request $request): View
    {
        $status = $request->query('status');
        $status = is_string($status) && isset(Chapter::STATUS[$status]) ? $status : null;

        return view('admin.chapter.index', [
            'daftar' => Chapter::with(['pengaju', 'penangan'])->when($status, fn ($q) => $q->where('status', $status))
                ->orderByRaw("case status when 'diajukan' then 0 when 'disetujui' then 1 else 2 end")->latest('id')->paginate(20)->withQueryString(),
            'status' => $status,
            'jumlahBaru' => Chapter::where('status', Chapter::DIAJUKAN)->count(),
        ]);
    }

    public function putuskan(Request $request, Chapter $chapter, LayananChapter $layanan): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in([Chapter::DISETUJUI, Chapter::DITOLAK, Chapter::NONAKTIF])],
            'pesan' => ['nullable', 'required_unless:status,'.Chapter::DISETUJUI, 'string', 'min:5', 'max:500'],
        ], ['pesan.required_unless' => 'Tulis alasannya agar pengaju tahu apa yang perlu diperbaiki.'], ['pesan' => 'pesan untuk pengaju']);
        $chapter = $layanan->putuskan($request->user(), $chapter, $data['status'], $data['pesan'] ?? null);

        return back()->with('status', 'Chapter '.$chapter->namaDaerah().': '.$chapter->statusLabel().'.');
    }
}
