<?php

namespace App\Http\Requests;

use App\Support\Minat;
use App\Support\Survei;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Survei profil anggota (3 langkah). Dipakai saat profil awal dan saat mengubah profil. */
class ProfilRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    protected function prepareForValidation(): void
    {
        // Bukan teks (mis. wa[]=…) dibiarkan apa adanya agar ditolak validasi, bukan 500 di normalisasi
        $wa = $this->input('wa');
        $ig = $this->input('instagram');
        // Form sejak 23 Nov: centang minat (minati[slug]=1) lalu level. Kategori tidak dicentang = "tidak", apa pun radionya.
        $minati = $this->input('minati');
        if (is_array($minati)) {
            $level = is_array($this->input('minat')) ? $this->input('minat') : [];
            $this->merge(['minat' => collect(Minat::slug())->mapWithKeys(fn ($slug) => [
                $slug => ($minati[$slug] ?? '0') === '1' ? ($level[$slug] ?? null) : 'tidak',
            ])->all()]);
        }
        $this->merge([
            'wa' => is_string($wa) ? (filled($wa) ? Survei::normalWa($wa) : null) : $wa,
            'instagram' => is_array($ig) ? $ig : Survei::normalInstagram($ig),
            'tampil_di_direktori' => $this->boolean('tampil_di_direktori'),
            'tampil_instagram' => $this->boolean('tampil_instagram'),
            'terima_siaran' => $this->boolean('terima_siaran'),
        ]);
    }

    public function rules(): array
    {
        $diBawah18 = $this->input('rentang_usia') === Survei::DI_BAWAH_18;
        $levelMinat = ['tidak', ...array_keys(Minat::LEVEL)];

        return [
            // Langkah 1: data diri
            'nama' => ['required', 'string', 'min:2', 'max:100'],
            'nama_sertifikat' => ['required', 'string', 'min:2', 'max:120'],
            'wa' => ['required', 'regex:/^628[0-9]{7,12}$/'],
            'instagram' => ['nullable', 'regex:/^[a-z0-9._]{1,30}$/'],
            'provinsi' => ['required', 'regex:/^\d{2}$/', Rule::exists('wilayah', 'kode')->whereNull('induk')],
            'kabupaten' => ['required', 'regex:/^\d{2}\.\d{2}$/', Rule::exists('wilayah', 'kode')->where('induk', (string) $this->input('provinsi'))],
            'kecamatan' => ['required', 'regex:/^\d{2}\.\d{2}\.\d{2}$/', Rule::exists('wilayah', 'kode')->where('induk', (string) $this->input('kabupaten'))],
            'rentang_usia' => ['required', Rule::in(Survei::USIA)],
            'nama_wali' => [Rule::requiredIf($diBawah18), 'nullable', 'string', 'min:2', 'max:100'],
            'setuju_wali' => [$diBawah18 ? 'accepted' : 'nullable'],
            'profesi' => ['required', Rule::in(Survei::PROFESI)],
            'bio' => ['nullable', 'string', 'max:300'],

            // Langkah 2: minat & level
            'minat' => ['required', 'array:'.implode(',', Minat::slug())],
            'minat.*' => ['required', Rule::in($levelMinat)],
            'prioritas' => ['required', 'array', 'min:1', 'max:3'],
            'prioritas.*' => ['distinct', Rule::in(Minat::slug()), function (string $atribut, mixed $nilai, Closure $gagal) {
                if (($this->input('minat')[$nilai] ?? 'tidak') === 'tidak') {
                    $gagal('Kategori prioritas harus kategori yang kamu minati.');
                }
            }],
            'tools' => ['nullable', 'array'],
            'tools.*' => [Rule::in(Survei::TOOLS)],
            'topik_lain' => ['nullable', 'string', 'max:300'],
            'harapan' => ['required', 'string', 'min:5', 'max:500'],

            // Langkah 3: preferensi meetup
            'format_meetup' => ['required', Rule::in(array_keys(Survei::FORMAT))],
            'hari' => ['required', 'array', 'min:1'],
            'hari.*' => [Rule::in(Survei::HARI)],
            'waktu' => ['required', 'array', 'min:1'],
            'waktu.*' => [Rule::in(Survei::WAKTU)],
            'bersedia_pemateri' => ['required', Rule::in(array_keys(Survei::KESEDIAAN_PEMATERI))],
            'topik_pemateri' => ['nullable', 'string', 'max:160'],
            'bersedia_pengurus' => ['required', Rule::in(array_keys(Survei::KESEDIAAN_PENGURUS))],

            // Privasi
            'tampil_di_direktori' => ['boolean'],
            'tampil_instagram' => ['boolean'],
            'terima_siaran' => ['boolean'],
            'setuju_privasi' => [$this->routeIs('saya.profil.simpan-awal') ? 'accepted' : 'nullable'],
        ];
    }

    public function messages(): array
    {
        return [
            'wa.regex' => 'Format nomor WhatsApp belum benar. Contoh: 081234567890.',
            'kabupaten.exists' => 'Pilih kabupaten/kota yang ada di provinsi tersebut.',
            'kecamatan.exists' => 'Pilih kecamatan yang ada di kabupaten/kota tersebut.',
            'provinsi.*' => 'Pilih provinsi.',
            'instagram.regex' => 'Isi username atau link profil Instagram. Contoh: @namakamu.',
            'minat.*.required' => 'Pilih level untuk setiap kategori yang kamu centang (atau hapus centangnya).',
            'prioritas.required' => 'Pilih 1 sampai 3 kategori yang paling ingin kamu ikuti.',
            'prioritas.max' => 'Pilih maksimal 3 kategori prioritas.',
            'hari.required' => 'Pilih minimal satu hari.',
            'waktu.required' => 'Pilih minimal satu waktu.',
            'setuju_privasi.accepted' => 'Kamu perlu menyetujui kebijakan privasi untuk bergabung.',
            'setuju_wali.accepted' => 'Anggota di bawah 18 tahun perlu persetujuan orang tua/wali.',
            'nama_wali.required' => 'Isi nama orang tua/wali yang menyetujui.',
        ];
    }

    public function attributes(): array
    {
        return [
            'nama_sertifikat' => 'nama di sertifikat', 'wa' => 'nomor WhatsApp', 'rentang_usia' => 'usia',
            'harapan' => 'harapan', 'format_meetup' => 'format meetup', 'bersedia_pemateri' => 'kesediaan jadi pemateri',
            'bersedia_pengurus' => 'kesediaan jadi pengurus', 'nama_wali' => 'nama orang tua/wali',
        ];
    }
}
