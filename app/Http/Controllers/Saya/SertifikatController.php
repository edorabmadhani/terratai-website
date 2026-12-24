<?php

namespace App\Http\Controllers\Saya;

use App\Http\Controllers\Controller;
use App\Models\Sertifikat;
use App\Services\LayananSertifikat;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\Response;

class SertifikatController extends Controller
{
    public function unduh(Sertifikat $sertifikat, LayananSertifikat $layanan): Response
    {
        Gate::authorize('unduh-sertifikat', $sertifikat);

        return $layanan->pdf($sertifikat);
    }
}
