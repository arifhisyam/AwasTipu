<?php

namespace App\Http\Requests\Admin;

use App\Enums\ReportStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListReportsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // route is already behind `can:admin`
    }

    public function rules(): array
    {
        return [
            'status' => ['nullable', Rule::enum(ReportStatus::class)],
            'page' => ['nullable', 'integer', 'min:1'],
        ];
    }

    public function messages(): array
    {
        return [
            'status' => 'Status laporan tidak dikenal.',
        ];
    }

    public function status(): ReportStatus
    {
        return ReportStatus::tryFrom((string) $this->validated('status')) ?? ReportStatus::Pending;
    }
}
