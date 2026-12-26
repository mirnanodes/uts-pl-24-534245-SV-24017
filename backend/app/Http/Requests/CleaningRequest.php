<?php

namespace App\Http\Requests;

use App\Enums\CleaningLevel;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class CleaningRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, mixed>>
     */
    public function rules(): array
    {
        return [
            'cleaning_level' => ['required', Rule::enum(CleaningLevel::class)],
            'cleaning_done_at' => ['required', 'date'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'cleaning_level.required' => 'Tingkat kotor wajib dipilih.',
            'cleaning_level.'.Enum::class => 'Tingkat kotor yang dipilih tidak valid.',
            'cleaning_done_at.required' => 'Perkiraan selesai wajib diisi.',
            'cleaning_done_at.date' => 'Perkiraan selesai harus berupa tanggal dan jam.',
        ];
    }
}
