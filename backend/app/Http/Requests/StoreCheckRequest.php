<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCheckRequest extends FormRequest
{
    /** Checking is public: no login required. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'text' => ['required', 'string', 'min:3', 'max:5000'],
        ];
    }

    public function messages(): array
    {
        return [
            'text.required' => 'Tempel pesan, link, nomor HP, atau nomor rekening yang ingin dicek.',
            'text.string' => 'Isi pesan tidak valid.',
            'text.min' => 'Pesan terlalu pendek. Tempel minimal 3 karakter.',
            'text.max' => 'Pesan terlalu panjang. Maksimal 5.000 karakter.',
        ];
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('text'))) {
            $this->merge(['text' => trim($this->input('text'))]);
        }
    }
}
