<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** ID kunci gateway PWT AI milik satu anggota di Token Manager. Kuncinya sendiri tidak disimpan. */
#[Fillable(['user_id', 'atm_key_id', 'dicabut_at'])]
class KunciPwtAi extends Model
{
    protected $table = 'kunci_pwt_ai';

    protected function casts(): array
    {
        return ['dicabut_at' => 'datetime'];
    }

    public function pemilik(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function scopeAktif(Builder $q): Builder
    {
        return $q->whereNull('dicabut_at');
    }
}
