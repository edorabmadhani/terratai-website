<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Guarded(['id'])]
class VotingPemilih extends Model
{
    protected $table = 'voting_pemilih';

    /** @return BelongsTo<Voting, $this> */
    public function voting(): BelongsTo
    {
        return $this->belongsTo(Voting::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
