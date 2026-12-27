<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DesaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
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
                'max:50',
                Rule::unique('desa', 'nama')
                    ->where('kecamatan', $this->input('kecamatan'))
                    ->where('kabupaten', $this->input('kabupaten'))
                    ->ignore($this->route('desa')),
            ],
            'kecamatan' => ['required', 'string', 'max:50'],
            'kabupaten' => ['required', 'string', 'max:50'],
            'provinsi' => ['required', 'string', 'max:50'],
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
            'nama.required' => 'Nama desa wajib diisi.',
            'nama.unique' => 'Desa ini sudah ada di kecamatan dan kabupaten yang sama.',
            'kecamatan.required' => 'Kecamatan wajib diisi.',
            'kabupaten.required' => 'Kabupaten wajib diisi.',
            'provinsi.required' => 'Provinsi wajib diisi.',
        ];
    }
}