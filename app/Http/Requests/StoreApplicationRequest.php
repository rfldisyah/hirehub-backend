<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreApplicationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isApplicant();
    }

    public function rules(): array
    {
        return [
            'job_id' => 'required|exists:jobs,id',
            'resume' => 'required|file|mimes:pdf|max:2048', // Max 2MB
        ];
    }

    public function messages(): array
    {
        return [
            'resume.max' => 'Resume file size must not exceed 2MB',
            'resume.mimes' => 'Resume must be a PDF file',
        ];
    }
}
