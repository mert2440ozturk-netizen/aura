<?php

namespace App\Http\Requests;

use App\Models\Document;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CrossAnalysisRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'scan_id' => [
                'nullable',
                'integer',
                'min:1',
            ],
            'document_category' => [
                'sometimes',
                'string',
                Rule::in(Document::CATEGORIES),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'scan_id.integer' => (
            'Tarama kimliği tam sayı olmalıdır.'
            ),
            'scan_id.min' => (
            'Tarama kimliği en az 1 olmalıdır.'
            ),
            'document_category.string' => (
            'Doküman kategorisi metin olmalıdır.'
            ),
            'document_category.in' => (
            'Geçersiz bir doküman kategorisi seçildi.'
            ),
        ];
    }
}
