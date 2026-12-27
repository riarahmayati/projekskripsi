<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MusimTanamRequest extends FormRequest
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
            'tahun' => [
                'required',
                'integer',
                'between:2020,2100',
                Rule::unique('musim_tanam', 'tahun')
                    ->where('poktan_id', $this->user()->poktan_id)
                    ->where('periode', $this->input('periode'))
                    ->ignore($this->route('musim_tanam')),
            ],
            'periode' => ['required', 'in:1,2,3'],
            'tanggal_mulai' => ['nullable', 'date'],
            'tanggal_selesai' => ['nullable', 'date', 'after_or_equal:tanggal_mulai'],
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
            'tahun.required' => 'Tahun wajib diisi.',
            'tahun.integer' => 'Tahun harus berupa angka.',
            'tahun.between' => 'Tahun harus antara 2020 dan 2100.',
            'tahun.unique' => 'Musim tanam dengan tahun dan periode ini sudah ada.',
            'periode.required' => 'Periode wajib dipilih.',
            'periode.in' => 'Periode hanya boleh MT 1, MT 2, atau MT 3.',
            'tanggal_selesai.after_or_equal' => 'Tanggal selesai tidak boleh sebelum tanggal mulai.',
        ];
    }
}