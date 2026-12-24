<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Minat satu anggota pada satu kategori (daftar kategori: App\Support\Minat). */
#[Fillable(['user_id', 'kategori', 'level', 'prioritas'])]
class MinatAnggota extends Model
{
    protected $table = 'minat_anggota';

    protected function casts(): array
    {
        return ['prioritas' => 'boolean'];
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
