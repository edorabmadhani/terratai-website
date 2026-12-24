<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Data rujukan wilayah Kemendagri (lihat App\Support\Wilayah untuk pencarian & label). */
class Wilayah extends Model
{
    protected $table = 'wilayah';

    protected $primaryKey = 'kode';

    protected $keyType = 'string';

    public $incrementing = false;

    public $timestamps = false;
}
