<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class MergePairRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('merge', $this->route('pair')) ?? false;
    }

    public function rules(): array
    {
        $pair = $this->route('pair');

        return [
            'survivor_id' => ['required', 'integer', Rule::in([$pair->lead_a_id, $pair->lead_b_id])],
        ];
    }

    public function messages(): array
    {
        return ['survivor_id.in' => 'The survivor must be one of the two leads in this pair.'];
    }
}
