<?php

namespace App\Services;

use App\Models\User;
use App\Models\Voting;
use App\Models\VotingOpsi;
use App\Models\VotingPemilih;
use App\Models\VotingSuara;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Satu-satunya jalur memberi suara: satu anggota satu kali per voting, pilihan final. */
class LayananVoting
{
    /** @param list<int> $opsiId */
    public function pilih(Voting $voting, User $user, array $opsiId): void
    {
        $opsiId = array_values(array_unique(array_map('intval', $opsiId)));
        DB::transaction(function () use ($voting, $user, $opsiId) {
            $voting = Voting::whereKey($voting->id)->lockForUpdate()->firstOrFail();
            if (! $voting->dibuka()) {
                throw new RuntimeException('Voting ini sudah ditutup atau belum dibuka.');
            }
            $maks = $voting->jenis === 'banyak' ? (int) ($voting->maks_pilihan ?: $voting->opsi()->count()) : 1;
            if ($opsiId === [] || count($opsiId) > $maks) {
                throw new RuntimeException($maks === 1 ? 'Pilih satu jawaban.' : "Pilih 1 sampai {$maks} jawaban.");
            }
            if (VotingOpsi::where('voting_id', $voting->id)->whereIn('id', $opsiId)->count() !== count($opsiId)) {
                throw new RuntimeException('Pilihan tidak dikenal. Muat ulang halaman lalu coba lagi.');
            }
            try {
                VotingPemilih::create(['voting_id' => $voting->id, 'user_id' => $user->id]);
            } catch (UniqueConstraintViolationException) {
                throw new RuntimeException('Kamu sudah memilih di voting ini.');
            }
            VotingOpsi::whereIn('id', $opsiId)->increment('jumlah');
            // Voting rahasia: siapa-memilih-apa TIDAK disimpan sama sekali
            if (! $voting->rahasia) {
                foreach ($opsiId as $id) {
                    VotingSuara::create(['voting_id' => $voting->id, 'opsi_id' => $id, 'user_id' => $user->id]);
                }
            }
        });
    }
}
