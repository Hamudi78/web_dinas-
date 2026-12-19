<?php

namespace App\Http\Requests;

use App\Models\Rekening;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RekeningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('pagu_anggaran')) {
            $this->merge([
                'pagu_anggaran' => preg_replace('/[^0-9]/', '', (string) $this->input('pagu_anggaran')),
            ]);
        }
    }

    public function rules(): array
    {
        $rekening = $this->route('rekening');

        return [
            'bidang_id' => ['required', 'integer', 'exists:bidangs,id'],
            'kode_rekening' => [
                'required',
                'string',
                'max:30',
                Rule::unique('rekenings', 'kode_rekening')->ignore($rekening?->id),
            ],
            'uraian' => ['required', 'string', 'max:255'],
            'sumber_dana' => ['required', 'string', 'max:50'],
            'tahun' => ['required', 'integer', 'between:2020,2100'],
            'pagu_anggaran' => ['required', 'numeric', 'min:0'],
            'keterangan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $rekening = $this->route('rekening');

                if (! $rekening instanceof Rekening || $validator->errors()->has('pagu_anggaran')) {
                    return;
                }

                $sudahTerpakai = $rekening->totalDicairkan() + $rekening->totalKomitmen();

                if ((float) $this->input('pagu_anggaran') < $sudahTerpakai) {
                    $validator->errors()->add(
                        'pagu_anggaran',
                        'Pagu anggaran tidak boleh lebih kecil dari dana yang sudah dicairkan dan masih diproses (' . rupiah($sudahTerpakai) . ').'
                    );
                }
            },
        ];
    }
}
