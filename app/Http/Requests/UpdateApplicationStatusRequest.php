<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateApplicationStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->isRecruiter() || $this->user()->isAdmin();
    }

    public function rules(): array
    {
        return [
            'status' => 'required|in:applied,screening,interview,offered,rejected',
        ];
    }
}
