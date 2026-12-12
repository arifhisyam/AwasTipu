<?php

namespace App\Http\Requests;

use App\Enums\EntityType;
use App\Enums\Modus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;

class StoreReportRequest extends FormRequest
{
    public const MAX_EVIDENCES = 3;

    public const MAX_EVIDENCE_KB = 5 * 1024;

    /** Route is behind auth:sanctum; any logged-in user may report. */
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'entity_type' => ['required', Rule::enum(EntityType::class)],
            'entity_value' => ['required', 'string', 'max:500'],
            'bank_name' => ['nullable', 'string', 'max:50'],
            'modus' => ['required', Rule::enum(Modus::class)],
            'description' => ['required', 'string', 'min:20', 'max:2000'],
            'evidences' => ['required', 'array', 'min:1', 'max:'.self::MAX_EVIDENCES],
            // Only real raster images (checked by content, not just extension). SVG is never allowed.
            'evidences.*' => ['required', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(self::MAX_EVIDENCE_KB)],
        ];
    }

    public function messages(): array
    {
        return [
            'entity_type.required' => 'Pilih jenis yang dilaporkan.',
            'entity_type.enum' => 'Jenis yang dilaporkan tidak valid.',
            'entity_value.required' => 'Isi nomor HP, nomor rekening, atau link yang dilaporkan.',
            'entity_value.max' => 'Isian terlalu panjang.',
            'bank_name.max' => 'Nama bank maksimal 50 karakter.',
            'modus.required' => 'Pilih jenis penipuan.',
            'modus.enum' => 'Jenis penipuan tidak valid.',
            'description.required' => 'Ceritakan kejadiannya.',
            'description.min' => 'Ceritakan kejadiannya minimal 20 karakter.',
            'description.max' => 'Cerita maksimal 2.000 karakter.',
            'evidences.required' => 'Lampirkan minimal 1 tangkapan layar sebagai bukti.',
            'evidences.min' => 'Lampirkan minimal 1 tangkapan layar sebagai bukti.',
            'evidences.max' => 'Maksimal '.self::MAX_EVIDENCES.' gambar bukti.',
            'evidences.*.image' => 'Bukti harus berupa gambar (JPG, PNG, atau WEBP).',
            'evidences.*.mimes' => 'Bukti harus berupa gambar JPG, PNG, atau WEBP.',
            'evidences.*.max' => 'Ukuran setiap gambar maksimal 5 MB.',
            'evidences.*.uploaded' => 'Gambar gagal diunggah. Coba lagi atau pakai gambar yang lebih kecil.',
        ];
    }

    protected function prepareForValidation(): void
    {
        foreach (['entity_value', 'bank_name', 'description'] as $field) {
            if (is_string($this->input($field))) {
                $this->merge([$field => trim($this->input($field))]);
            }
        }
    }
}
