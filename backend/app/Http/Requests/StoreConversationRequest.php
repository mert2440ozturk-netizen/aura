<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreConversationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('title')) {
            return;
        }

        $title = trim((string) $this->input('title'));

        $this->merge([
            'title' => $title === '' ? null : $title,
        ]);
    }

    public function rules(): array
    {
        return [
            'title' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.string' => (
                'Sohbet başlığı metin olmalıdır.'
            ),
            'title.max' => (
                'Sohbet başlığı en fazla 255 '
                .'karakter olabilir.'
            ),
        ];
    }
}
