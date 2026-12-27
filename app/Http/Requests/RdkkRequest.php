<?php

namespace App\Http\Requests;

use App\Models\Rdkk;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RdkkRequest extends FormRequest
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
        $poktanId = $this->user()->poktan_id;

        return [
            'tahun' => [
                'required',
                'integer',
                'between:2020,2100',
                Rule::unique('rdkk', 'tahun')->where('poktan_id', $poktanId)->ignore($this->route('rdkk')),
            ],
            'kios_id' => ['nullable', 'integer', Rule::exists('kios', 'id')],
            'status' => ['required', Rule::in(array_keys(Rdkk::STATUS))],
            'tanggal_diserahkan' => ['nullable', 'required_unless:status,disusun', 'date', 'before_or_equal:today'],
            'tanggal_ditetapkan' => ['nullable', 'required_if:status,ditetapkan', 'date', 'after_or_equal:tanggal_diserahkan'],
            'keterangan' => ['nullable', 'string', 'max:255'],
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
            'tahun.required' => 'Tahun RDKK wajib diisi.',
            'tahun.between' => 'Tahun RDKK tidak wajar.',
            'tahun.unique' => 'RDKK tahun ini sudah dicatat. Ubah data yang sudah ada.',
            'kios_id.exists' => 'Kios tidak ditemukan.',
            'status.in' => 'Status RDKK tidak dikenal.',
            'tanggal_diserahkan.required_unless' => 'Isi tanggal RDKK diserahkan ke PPL.',
            'tanggal_diserahkan.before_or_equal' => 'Tanggal diserahkan tidak boleh di masa depan.',
            'tanggal_ditetapkan.required_if' => 'Isi tanggal RDKK ditetapkan (tercatat di e-RDKK).',
            'tanggal_ditetapkan.after_or_equal' => 'Tanggal ditetapkan tidak boleh sebelum tanggal diserahkan.',
        ];
    }
}