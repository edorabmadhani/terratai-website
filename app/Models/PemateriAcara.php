<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Pemateri satu acara. user_id kosong = pemateri dari luar komunitas. */
#[Fillable(['acara_id', 'user_id', 'nama', 'topik', 'urutan'])]
class PemateriAcara extends Model
{
    protected $table = 'pemateri_acara';

    /** @return BelongsTo<Acara, $this> */
    public function acara(): BelongsTo
    {
        return $this->belongsTo(Acara::class);
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
