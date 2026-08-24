<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StartWebsiteScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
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
        ];
    }
}
