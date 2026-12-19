<?php

namespace App\Http\Requests;

use App\Models\Rekening;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;

class StorePencairanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if ($this->has('jumlah')) {
            $this->merge([
                'jumlah' => preg_replace('/[^0-9]/', '', (string) $this->input('jumlah')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'rekening_id' => ['required', 'integer', 'exists:rekenings,id'],
            'tanggal' => ['required', 'date'],
            'jumlah' => ['required', 'numeric', 'min:1'],
            'penerima' => ['required', 'string', 'max:150'],
            'keperluan' => ['required', 'string', 'max:2000'],
            'catatan' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($validator->errors()->isNotEmpty()) {
                    return;
                }

                $rekening = Rekening::find($this->input('rekening_id'));

                if (! $rekening) {
                    return;
                }

                $tersedia = $rekening->sisaDapatDiajukan();

                if ((float) $this->input('jumlah') > $tersedia + 0.001) {
                    $validator->errors()->add(
                        'jumlah',
                        'Jumlah pencairan melebihi sisa anggaran yang dapat diajukan (' . rupiah($tersedia) . ').'
                    );
                }
            },
        ];
    }
}
