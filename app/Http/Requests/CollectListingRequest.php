<?php

namespace App\Http\Requests;

use App\Models\CollectionRecord;
use Illuminate\Validation\Rule;

class CollectListingRequest extends SaveListingRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('submit-collection');
    }

    public function rules(): array
    {
        return array_replace(parent::rules(), [
            'intent' => ['required', 'in:save'],
            'rental_contacts' => ['prohibited'],
            'source' => ['required', Rule::in(array_keys(CollectionRecord::SOURCES))],
            'owner_name' => ['required', 'string', 'max:150'],
            'owner_contact' => ['required', 'string', 'max:200'],
        ]);
    }
}
