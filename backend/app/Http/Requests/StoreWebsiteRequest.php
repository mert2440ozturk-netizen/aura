<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreWebsiteRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $baseUrl = $this->input('base_url');

        if (is_string($baseUrl)) {
            $this->merge([
                'base_url' => rtrim(trim($baseUrl), '/'),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'name' => [
                'required',
                'string',
                'max:150',
            ],
            'base_url' => [
                'required',
                'string',
                'max:2048',
                'url:http,https',
                Rule::unique('websites', 'base_url')
                    ->where(
                        fn ($query) => $query->where(
                            'department_id',
                            $this->user()?->department_id
                        )
                    ),
            ],
            'max_pages' => [
                'sometimes',
                'integer',
                'min:1',
                'max:100',
            ],
            'request_delay_ms' => [
                'sometimes',
                'integer',
                'min:100',
                'max:10000',
            ],
            'timeout_seconds' => [
                'sometimes',
                'integer',
                'min:1',
                'max:30',
            ],
            'is_active' => [
                'sometimes',
                'boolean',
            ],
        ];
    }
}
