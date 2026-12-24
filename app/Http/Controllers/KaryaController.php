<?php

namespace App\Http\Controllers;

use App\Models\Karya;
use App\Models\Komentar;
use App\Support\Minat;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KaryaController extends Controller
{
    public function index(Request $request): View
    {
        $kategori = in_array($request->query('kategori'), Minat::slug(), true) ? $request->query('kategori') : null;

        return view('karya.index', [
            'daftar' => Karya::tayang()->with('pembuat')->when($kategori, fn ($q) => $q->where('kategori', $kategori))->latest()->paginate(12)->withQueryString(),
            'kategori' => $kategori,
        ]);
    }

    public function show(string $slug): View
    {
        $karya = Karya::tayang()->where('slug', $slug)->with('pembuat')->firstOrFail();

        return view('karya.show', [
            'karya' => $karya,
            'komentarDaftar' => Komentar::daftarUntuk($karya),
            'lainnya' => Karya::tayang()->where('user_id', $karya->user_id)->whereKeyNot($karya->id)->latest()->limit(3)->get(),
        ]);
    }
}
