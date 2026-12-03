<?php

namespace App\Http\Requests;

use App\Models\Lead;
use Illuminate\Foundation\Http\FormRequest;

class ScanRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Lead::class) ?? false;
    }

    public function rules(): array
    {
        return [
            'source' => ['required', 'string', 'max:64'],
            'csv' => ['required_without:file', 'nullable', 'string', 'max:500000'],
            'file' => ['required_without:csv', 'nullable', 'file', 'mimes:csv,txt', 'max:2048'],
        ];
    }

    /** The CSV text, from the pasted box or the uploaded file. */
    public function csvText(): string
    {
        if ($this->hasFile('file')) {
            return (string) file_get_contents($this->file('file')->getRealPath());
        }

        return (string) $this->input('csv');
    }
}
