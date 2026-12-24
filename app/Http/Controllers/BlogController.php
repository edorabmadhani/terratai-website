<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use App\Models\Komentar;
use App\Support\Minat;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(Request $request): View
    {
        $kategori = in_array($request->query('kategori'), Minat::slug(), true) ? $request->query('kategori') : null;

        return view('blog.index', [
            'daftar' => Artikel::terbit()->with('penulis')->when($kategori, fn ($q) => $q->where('kategori', $kategori))->paginate(12)->withQueryString(),
            'kategori' => $kategori,
        ]);
    }

    public function show(string $slug): View
    {
        $artikel = Artikel::where('slug', $slug)->with('penulis', 'acara')->firstOrFail();
        abort_unless($artikel->sudahTerbit(), 404);

        return view('blog.show', [
            'artikel' => $artikel,
            'komentarDaftar' => Komentar::daftarUntuk($artikel),
            'terkait' => Artikel::terbit()->whereKeyNot($artikel->id)->when($artikel->kategori, fn ($q) => $q->where('kategori', $artikel->kategori))->limit(3)->get(),
        ]);
    }

    public function feed(): Response
    {
        $xml = '<?xml version="1.0" encoding="UTF-8"?>'."\n".view('blog.feed', ['daftar' => Artikel::terbit()->with('penulis')->limit(20)->get()])->render();

        return response($xml, 200, ['Content-Type' => 'application/rss+xml; charset=UTF-8']);
    }
}
