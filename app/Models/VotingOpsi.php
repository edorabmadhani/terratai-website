<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Guarded;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Guarded(['id'])]
class VotingOpsi extends Model
{
    protected $table = 'voting_opsi';

    /** @return BelongsTo<Voting, $this> */
    public function voting(): BelongsTo
    {
        return $this->belongsTo(Voting::class);
    }

    /** @return HasMany<VotingSuara, $this> */
    public function suara(): HasMany
    {
        return $this->hasMany(VotingSuara::class, 'opsi_id');
    }
}
