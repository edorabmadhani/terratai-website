<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    public function definition(): array
    {
        $nama = fake()->name();

        return [
            'google_id' => (string) fake()->unique()->numerify('1##################'),
            'email' => fake()->unique()->userName().'@contoh.test',
            'nama' => $nama,
            'nama_sertifikat' => $nama,
            'username' => Str::slug($nama).'-'.fake()->unique()->numberBetween(10, 9999),
            'remember_token' => Str::random(10),
        ];
    }

    /** Anggota yang sudah menyelesaikan survei profil. */
    public function lengkap(): static
    {
        return $this->state(fn () => [
            'wa' => '628'.fake()->numerify('##########'),
            // Kecamatan di Banyumas Raya (+ satu di luar); domisili diturunkan otomatis (User::booted)
            'kode_wilayah' => fake()->randomElement(['33.02.24', '33.02.25', '33.02.26', '33.02.27', '33.02.21', '33.03.01', '33.01.01', '33.04.01', '33.05.01', '34.71.01']),
            'rentang_usia' => fake()->randomElement(['18-24', '25-34', '35-44', '45 ke atas']),
            'profesi' => fake()->randomElement(['Mahasiswa', 'Karyawan swasta', 'Pelaku UMKM / pengusaha', 'Guru / dosen', 'Developer / IT', 'Freelancer / kreator konten']),
            'format_meetup' => fake()->randomElement(['offline', 'online', 'keduanya']),
            'profil_lengkap_at' => now(),
            'setuju_privasi_at' => now(),
            'versi_privasi' => '2026-11',
        ]);
    }
}
