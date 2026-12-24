<?php

namespace App\Http\Requests;

use App\Services\PemrosesFoto;
use App\Support\Minat;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Isian karya: dipakai anggota (Saya\KaryaController) dan pengurus (Admin\KaryaController). Hak akses dicek di controller. */
class KaryaRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        return [
            'judul' => ['required', 'string', 'min:4', 'max:120'],
            'ringkasan' => ['required', 'string', 'min:20', 'max:200'],
            'deskripsi' => ['nullable', 'string', 'max:5000'],
            'tautan' => ['nullable', 'url:https', 'max:300'],
            'kategori' => ['nullable', Rule::in(Minat::slug())],
            'foto' => ['nullable', ...PemrosesFoto::aturan()],
        ];
    }

    public function messages(): array
    {
        return ['tautan.url' => 'Tautan harus diawali https://'];
    }
}
