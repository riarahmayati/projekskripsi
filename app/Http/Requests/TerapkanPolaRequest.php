<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TerapkanPolaRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Tahun harus punya musim tanam di poktan ini. Paling sedikit satu MT diberi komoditas.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $komoditasSah = ['nullable', 'integer', Rule::exists('komoditas', 'id')];

        return [
            'tahun' => ['required', 'integer', Rule::exists('musim_tanam', 'tahun')->where('poktan_id', $this->user()->poktan_id)],
            'pola' => ['required', 'array'],
            'pola.1' => [...$komoditasSah, 'required_without_all:pola.2,pola.3'],
            'pola.2' => $komoditasSah,
            'pola.3' => $komoditasSah,
            'timpa' => ['boolean'],
            'ikuti_realisasi' => ['boolean'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'tahun.required' => 'Tahun wajib dipilih.',
            'tahun.exists' => 'Belum ada musim tanam pada tahun tersebut.',
            'pola.1.required_without_all' => 'Pilih komoditas paling sedikit untuk satu musim tanam.',
            'pola.*.exists' => 'Komoditas yang dipilih tidak ditemukan.',
        ];
    }

    /**
     * Pola dalam bentuk periode => komoditas_id (null jika MT itu tidak diisi).
     *
     * @return array<int, int|null>
     */
    public function pola(): array
    {
        return collect([1, 2, 3])
            ->mapWithKeys(fn (int $periode) => [$periode => $this->filled("pola.{$periode}") ? $this->integer("pola.{$periode}") : null])
            ->all();
    }
}