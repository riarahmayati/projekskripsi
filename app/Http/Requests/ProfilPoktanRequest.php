<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProfilPoktanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Ketua poktan hanya mengubah nama poktan, nama ketua, dan nama PPL.
     * Gapoktan dan wilayah hamparan (dusun, desa, kecamatan) diatur Super Admin
     * dari master alamat, jadi sengaja tidak ada di sini.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $poktan = $this->user()->poktan;

        return [
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('poktan', 'nama')
                    ->where('desa', $poktan->desa)
                    ->where('kecamatan', $poktan->kecamatan)
                    ->ignore($poktan->id),
            ],
            'nama_ketua' => ['required', 'string', 'max:100'],
            'nama_ppl' => ['nullable', 'string', 'max:100'],
        ];
    }

    /**
     * Pesan kesalahan dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'nama.required' => 'Nama kelompok tani wajib diisi.',
            'nama.unique' => 'Kelompok tani dengan nama ini sudah terdaftar di desa yang sama.',
            'nama_ketua.required' => 'Nama ketua poktan wajib diisi.',
        ];
    }
}