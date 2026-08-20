<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreMessageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (! $this->has('message')) {
            return;
        }

        $this->merge([
            'message' => trim(
                (string) $this->input('message')
            ),
        ]);
    }

    public function rules(): array
    {
        return [
            'message' => [
                'required',
                'string',
                'min:2',
                'max:4000',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'message.required' => (
                'Gönderilecek mesaj zorunludur.'
            ),
            'message.string' => (
                'Mesaj metin olmalıdır.'
            ),
            'message.min' => (
                'Mesaj en az 2 karakter olmalıdır.'
            ),
            'message.max' => (
                'Mesaj en fazla 4000 karakter olabilir.'
            ),
        ];
    }
}
