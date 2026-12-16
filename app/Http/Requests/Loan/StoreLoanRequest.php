<?php

namespace App\Http\Requests\Loan;

use Illuminate\Foundation\Http\FormRequest;

class StoreLoanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isMahasiswa() ?? false;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'equipment_id' => ['required', 'integer', 'exists:equipments,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'start_date' => ['required', 'date', 'after_or_equal:today'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'purpose' => ['required', 'string', 'min:3', 'max:1000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'equipment_id.required' => 'Alat yang dipinjam wajib dipilih.',
            'equipment_id.exists' => 'Alat yang dipilih tidak ditemukan.',
            'quantity.required' => 'Jumlah unit wajib diisi.',
            'quantity.integer' => 'Jumlah unit harus berupa angka bulat.',
            'quantity.min' => 'Jumlah unit minimal 1.',
            'start_date.required' => 'Tanggal mulai pinjam wajib diisi.',
            'start_date.date' => 'Format tanggal mulai tidak valid.',
            'start_date.after_or_equal' => 'Tanggal mulai pinjam tidak boleh sebelum hari ini.',
            'end_date.required' => 'Tanggal selesai pinjam wajib diisi.',
            'end_date.date' => 'Format tanggal selesai tidak valid.',
            'end_date.after_or_equal' => 'Tanggal selesai tidak boleh lebih awal dari tanggal mulai.',
            'purpose.required' => 'Keperluan peminjaman wajib diisi.',
            'purpose.min' => 'Keperluan peminjaman minimal 3 karakter.',
            'purpose.max' => 'Keperluan peminjaman maksimal 1000 karakter.',
        ];
    }
}
