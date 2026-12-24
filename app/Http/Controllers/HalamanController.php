<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class HalamanController extends Controller
{
    public function tentang(): View
    {
        return view('tentang');
    }

    public function privasi(): View
    {
        return view('privasi');
    }
}
