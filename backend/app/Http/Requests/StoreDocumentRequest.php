<?php

namespace App\Http\Requests;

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

            'file' => [
                'bail', // aynı alanın ilk doğrulama hatasından sonra diğer kuralları çalıştırmayı durdurur. Böylece 11 MB dosya için yalnızca boyut mesajı gösterilir.
                'required',
                'file',
                'max:10240', // 10 MB sınırı koyar
                'extensions:pdf,doc,docx,txt', // Dosya adının sonundaki gerçek uzantıyı kontrol eder.
                //Sadece dosya adını değiştirerek .exe dosyasını .pdf gibi gösterme girişimlerini engeller.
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
        ];
    }
}
