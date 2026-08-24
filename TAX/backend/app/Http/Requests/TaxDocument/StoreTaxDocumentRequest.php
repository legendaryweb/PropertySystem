<?php

namespace App\Http\Requests\TaxDocument;

use Illuminate\Foundation\Http\FormRequest;

class StoreTaxDocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'tax_profile_id' => ['required', 'uuid', 'exists:tax_profiles,id'],
            'file' => ['required', 'file', 'max:20480', 'mimes:pdf,jpg,jpeg,png,webp,heic,heif'],
        ];
    }
}
