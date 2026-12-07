<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveContactRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', $this->route('listing'));
    }

    public function rules(): array
    {
        return [
            'whatsapp_number' => ['required', 'string', 'regex:/^\+[1-9][0-9]{7,14}$/D'],
            'consent' => ['accepted'],
        ];
    }
}
