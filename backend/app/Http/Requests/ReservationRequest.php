<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ReservationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'gear_id' => ['required', 'integer', 'exists:gears,id'],
            'renter_name' => ['required', 'string', 'max:100'],
            'quantity' => ['required', 'integer', 'min:1'],
            'pickup_at' => ['required', 'date', 'after:now'],
            'return_at' => ['required', 'date', 'after:pickup_at'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'required' => ':Attribute wajib diisi.',
            'date' => ':Attribute harus berupa tanggal dan jam.',
            'integer' => ':Attribute harus berupa angka bulat.',
            'gear_id.exists' => 'Alat tidak ditemukan.',
            'renter_name.max' => 'Nama penyewa maksimal :max karakter.',
            'quantity.min' => 'Jumlah minimal :min.',
            'pickup_at.after' => 'Waktu ambil harus setelah sekarang.',
            'return_at.after' => 'Waktu kembali harus setelah waktu ambil.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'gear_id' => 'alat',
            'renter_name' => 'nama penyewa',
            'quantity' => 'jumlah',
            'pickup_at' => 'waktu ambil',
            'return_at' => 'waktu kembali',
        ];
    }
}
