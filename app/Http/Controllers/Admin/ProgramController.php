<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Acara;
use App\Models\Program;
use App\Support\Audit;
use App\Support\Slug;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ProgramController extends Controller
{
    public function index(): View
    {
        return view('admin.program.index', ['daftar' => Program::query()->withCount('acara')->orderBy('urutan')->orderBy('id')->get()]);
    }

    public function create(): View
    {
        return view('admin.program.form', ['program' => new Program([
            'status' => Program::DRAF, 'ajakan' => 'acara', 'ikon' => 'users', 'urutan' => (int) Program::max('urutan') + 1,
        ])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $program = new Program($this->validasi($request));
        $program->slug = Slug::unik(Program::class, $program->nama);
        $program->save();
        Audit::catat('program.buat', $program, ['nama' => $program->nama]);

        return redirect()->route('admin.program.edit', $program)->with('status', 'Program tersimpan.');
    }

    public function edit(Program $program): View
    {
        return view('admin.program.form', ['program' => $program]);
    }

    public function update(Request $request, Program $program): RedirectResponse
    {
        $program->fill($this->validasi($request))->save();
        Audit::catat('program.ubah', $program, ['nama' => $program->nama, 'status' => $program->status]);

        return back()->with('status', 'Perubahan tersimpan.');
    }

    public function destroy(Program $program): RedirectResponse
    {
        DB::transaction(function () use ($program) {
            Acara::withTrashed()->where('program_id', $program->id)->update(['program_id' => null]);
            Audit::catat('program.hapus', $program, ['nama' => $program->nama]);
            $program->delete();
        });

        return redirect()->route('admin.program.index')->with('status', 'Program dihapus. Acaranya tetap ada.');
    }

    /** @return array<string, mixed> */
    private function validasi(Request $request): array
    {
        return $request->validate([
            'nama' => ['required', 'string', 'min:3', 'max:80'],
            'ringkasan' => ['required', 'string', 'min:30', 'max:200'],
            'untuk_siapa' => ['required', 'string', 'max:120'],
            'bentuk' => ['required', 'string', 'max:120'],
            'hasil' => ['required', 'string', 'max:120'],
            'deskripsi' => ['nullable', 'string', 'max:10000'],
            'ikon' => ['required', Rule::in(array_keys(Program::IKON))],
            'ajakan' => ['required', Rule::in(array_keys(Program::AJAKAN))],
            'status' => ['required', Rule::in(array_keys(Program::STATUS))],
            'urutan' => ['required', 'integer', 'min:0', 'max:999'],
        ]);
    }
}
