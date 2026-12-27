<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class JenisPupukRequest extends FormRequest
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
                Rule::unique('jenis_pupuk', 'nama')->ignore($this->route('jenis_pupuk')),
            ],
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
            'nama.required' => 'Nama jenis pupuk wajib diisi.',
            'nama.max' => 'Nama jenis pupuk maksimal 50 karakter.',
            'nama.unique' => 'Jenis pupuk ini sudah ada.',
        ];
    }
}