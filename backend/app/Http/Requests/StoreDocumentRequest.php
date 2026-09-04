<?php

namespace App\Http\Requests;

use App\Models\Document;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class StoreDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'title' => [
                'nullable',
                'string',
                'max:255',
            ],

            'category' => [
                'nullable',
                'string',
                Rule::in(Document::CATEGORIES),
            ],

            'file' => [
                'bail',
                'required',
                'file',
                'max:10240',
                'extensions:pdf,doc,docx,txt',

                'mimes:pdf,doc,docx,txt',
                'mimetypes:application/pdf,application/msword,application/vnd.openxmlformats-officedocument.wordprocessingml.document,text/plain',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.string' => 'Doküman başlığı metin olmalıdır.',
            'title.max' => 'Doküman başlığı en fazla 255 karakter olabilir.',

            'file.required' => 'Yüklenecek bir dosya seçmelisiniz.',
            'file.file' => 'Yüklenen içerik geçerli bir dosya olmalıdır.',
            'file.max' => 'Dosya boyutu en fazla 10 MB olabilir.',
            'file.extensions' => 'Yalnızca PDF, DOC, DOCX ve TXT uzantılı dosyalar yüklenebilir.',
            'file.mimes' => 'Dosyanın içeriği desteklenen bir dosya türüyle eşleşmiyor.',
            'file.mimetypes' => 'Dosyanın MIME türüne izin verilmiyor.',

            'category.string' => (
            'Doküman kategorisi metin olmalıdır.'
            ),
            'category.in' => (
            'Geçersiz bir doküman kategorisi seçildi.'
            ),

        ];
    }
}
