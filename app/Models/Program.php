<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Kegiatan tetap komunitas di /program. Acara bertanggal bisa menjadi bagian satu program (acara.program_id). */
#[Fillable(['nama', 'ringkasan', 'untuk_siapa', 'bentuk', 'hasil', 'deskripsi', 'ikon', 'ajakan', 'status', 'urutan'])]
class Program extends Model
{
    use SoftDeletes;

    protected $table = 'program';

    public const DRAF = 'draf';

    public const STATUS = ['draf' => 'Draf (tidak tampil)', 'segera' => 'Segera', 'berjalan' => 'Berjalan', 'selesai' => 'Selesai'];

    /** Tombol di halaman program: ikut lewat acara, atau mengundang Terratai lewat form kemitraan. */
    public const AJAKAN = ['acara' => 'Ikut lewat acara', 'kemitraan' => 'Undang Terratai (form kemitraan)'];

    /** Nama ikon di resources/ikon/lucide => label di panel. */
    public const IKON = [
        'users' => 'Orang berkumpul', 'graduation-cap' => 'Topi wisuda', 'laptop' => 'Laptop', 'presentation' => 'Presentasi',
        'monitor-play' => 'Kelas online', 'school' => 'Sekolah', 'store' => 'Toko', 'rocket' => 'Roket', 'trophy' => 'Piala',
        'megaphone' => 'Pengeras suara', 'handshake' => 'Jabat tangan', 'book-open' => 'Buku',
    ];

    /** @return HasMany<Acara, $this> */
    public function acara(): HasMany
    {
        return $this->hasMany(Acara::class);
    }

    public function scopeTampil(Builder $q): Builder
    {
        return $q->where('status', '!=', self::DRAF)->orderBy('urutan')->orderBy('id');
    }

    public function tampil(): bool
    {
        return $this->status !== self::DRAF;
    }

    public function statusLabel(): string
    {
        return $this->status === self::DRAF ? 'Draf' : (self::STATUS[$this->status] ?? $this->status);
    }

    public function url(): string
    {
        return route('program.show', $this->slug);
    }
}
