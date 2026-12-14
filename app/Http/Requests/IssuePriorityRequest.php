<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssuePriorityRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('issue_priorities')->ignore($this->route('priority'))],
            'rank' => ['required', 'integer', 'min:0', 'max:1000'],
            'icon' => ['required', 'string', 'max:40', 'regex:/^[a-z0-9-]+$/'], // Font Awesome icon name
            'color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'icon.regex' => 'Use a Font Awesome icon name, e.g. "arrow-up".',
            'color.regex' => 'Use a hex colour, e.g. #FF5630.',
        ];
    }
}
