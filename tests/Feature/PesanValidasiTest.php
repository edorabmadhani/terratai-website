<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Tests\TestCase;

class PesanValidasiTest extends TestCase
{
    use BantuUji, RefreshDatabase;

    public function test_setiap_aturan_yang_dipakai_punya_pesan_bahasa_indonesia(): void
    {
        $aturan = [
            'a' => 'required', 'b' => 'string', 'c' => 'min:5', 'd' => 'max:1', 'e' => 'url', 'f' => 'email', 'g' => 'integer',
            'h' => 'boolean', 'i' => 'array', 'j' => 'date', 'k' => 'image', 'l' => 'accepted', 'm' => 'after:2030-01-01',
            'n' => 'before:2000-01-01', 'o' => 'in:x', 'p' => 'regex:/^x$/', 'q' => 'required_unless:z,1', 'r' => 'mimes:jpg',
        ];
        $isian = ['b' => ['x'], 'c' => 'ab', 'd' => 'abc', 'e' => 'bukan url', 'f' => 'x', 'g' => 'x', 'h' => 'x', 'i' => 'x', 'j' => 'x',
            'k' => 'x', 'l' => 'no', 'm' => '2020-01-01', 'n' => '2020-01-01', 'o' => 'y', 'p' => 'y', 'r' => 'x'];

        foreach (Validator::make($isian, $aturan)->errors()->all() as $pesan) {
            $this->assertStringNotContainsString('validation.', $pesan, "Pesan mentah: {$pesan}");
        }
    }

    public function test_form_admin_menampilkan_pesan_yang_bisa_dibaca(): void
    {
        $this->actingAs($this->anggota(User::PENGURUS))->post(route('admin.acara.store'), [])
            ->assertSessionHasErrors(['judul' => 'Judul wajib diisi.']);
    }

    public function test_halaman_galat_berbahasa_indonesia(): void
    {
        $this->actingAs($this->anggota())->get('/admin')->assertForbidden()->assertSee('Akses ditolak');
        $this->assertSame('Halo!', __('Hello!', [], 'id'));
    }
}
