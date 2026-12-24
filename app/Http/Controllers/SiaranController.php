<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * Berhenti menerima siaran (email ke semua anggota) lewat tautan bertanda tangan di email, tanpa perlu masuk.
 * GET hanya menampilkan tombol (pemindai tautan di kotak masuk tidak ikut memberhentikan); POST juga dipakai
 * tombol "berhenti berlangganan" satu klik Gmail/Outlook (RFC 8058), jadi dikecualikan dari CSRF.
 */
class SiaranController extends Controller
{
    public function tampil(Request $request, User $user): View
    {
        return view('siaran-berhenti', ['user' => $user, 'aksi' => $request->fullUrl(), 'sudah' => $user->tolak_siaran_at !== null]);
    }

    public function berhenti(User $user): View|Response
    {
        if (! $user->tolak_siaran_at) {
            $user->forceFill(['tolak_siaran_at' => now()])->save();
            Audit::catat('email.berhenti', $user);
        }

        return view('siaran-berhenti', ['user' => $user, 'aksi' => null, 'sudah' => true]);
    }
}
