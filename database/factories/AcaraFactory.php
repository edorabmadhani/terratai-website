<?php

namespace Database\Factories;

use App\Models\Acara;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Acara>
 */
class AcaraFactory extends Factory
{
    public function definition(): array
    {
        $judul = 'Meetup '.fake()->unique()->words(3, true);
        $mulai = now()->addDays(fake()->numberBetween(7, 40))->setTime(13, 0);

        return [
            'slug' => Str::slug($judul),
            'judul' => Str::title($judul),
            'ringkasan' => fake()->sentence(14),
            'deskripsi' => fake()->paragraph(),
            'mulai_at' => $mulai,
            'selesai_at' => $mulai->copy()->addHours(3),
            'format' => 'offline',
            'lokasi' => 'Purwokerto',
            'kuota' => 40,
            'harga' => 0,
            'status' => Acara::TERBIT,
        ];
    }

    public function selesai(): static
    {
        return $this->state(function () {
            $mulai = now()->subDays(fake()->numberBetween(5, 120))->setTime(13, 0);

            return ['mulai_at' => $mulai, 'selesai_at' => $mulai->copy()->addHours(3)];
        });
    }

    public function draf(): static
    {
        return $this->state(fn () => ['status' => Acara::DRAF]);
    }
}
