<?php

namespace App\Http\Requests\Admin;

use App\Models\Desa;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class GapoktanRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Desa dipilih dari master alamat. Nama desa, kecamatan, dan kabupaten
     * disalin otomatis dari master, tidak diketik.
     */
    protected function prepareForValidation(): void
    {
        $desa = $this->filled('desa_id') ? Desa::find($this->integer('desa_id')) : null;

        $this->merge([
            'desa' => $desa?->nama,
            'kecamatan' => $desa?->kecamatan,
            'kabupaten' => $desa?->kabupaten,
        ]);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'nama' => [
                'required',
                'string',
                'max:100',
                Rule::unique('gapoktan', 'nama')
                    ->where('desa_id', $this->input('desa_id'))
                    ->ignore($this->route('gapoktan')),
            ],
            'desa_id' => ['required', 'integer', Rule::exists('desa', 'id')],
            'desa' => ['nullable', 'string'],
            'kecamatan' => ['nullable', 'string'],
            'kabupaten' => ['nullable', 'string'],
            'nama_ketua' => ['nullable', 'string', 'max:100'],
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
            'nama.required' => 'Nama gapoktan wajib diisi.',
            'nama.unique' => 'Gapoktan dengan nama ini sudah ada di desa tersebut.',
            'desa_id.required' => 'Pilih desa wilayah gapoktan.',
            'desa_id.exists' => 'Desa tidak ditemukan di master alamat.',
        ];
    }
}