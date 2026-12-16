<?php

namespace App\Http\Requests\Equipment;

use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $equipment = $this->route('equipment');

        return [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('equipments', 'code')->ignore($equipment?->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'total_stock' => ['required', 'integer', 'min:0'],
            'condition' => [
                'required',
                Rule::in([Equipment::CONDITION_BAIK, Equipment::CONDITION_RUSAK_RINGAN]),
            ],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'code.required' => 'Kode alat wajib diisi.',
            'code.unique' => 'Kode alat sudah digunakan.',
            'name.required' => 'Nama alat wajib diisi.',
            'category.required' => 'Kategori alat wajib diisi.',
            'total_stock.required' => 'Total stok wajib diisi.',
            'total_stock.integer' => 'Total stok harus berupa angka bulat.',
            'total_stock.min' => 'Total stok tidak boleh kurang dari 0.',
            'condition.required' => 'Kondisi alat wajib dipilih.',
            'condition.in' => 'Kondisi alat harus bernilai baik atau rusak_ringan.',
        ];
    }
}
