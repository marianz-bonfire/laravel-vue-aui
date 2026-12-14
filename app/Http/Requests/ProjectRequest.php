<?php

namespace App\Http\Requests;

use App\Enums\Appearance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProjectRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->key)) {
            $this->merge(['key' => strtoupper(trim($this->key))]);
        }
    }

    public function rules(): array
    {
        $project = $this->route('project');

        return [
            // Same key format as spaces: both appear in URLs and issue keys (RN-8).
            'key' => ['required', 'string', 'regex:'.SpaceRequest::KEY_PATTERN, Rule::unique('projects')->ignore($project)],
            'name' => ['required', 'string', 'max:100', Rule::unique('projects')->ignore($project)],
            'description' => ['nullable', 'string', 'max:255'],
            'appearance' => ['required', Rule::enum(Appearance::class)],
            'lead_id' => ['nullable', 'integer', 'exists:users,id'],
        ];
    }

    public function messages(): array
    {
        return ['key.regex' => 'The key must be 2–10 upper-case letters or digits, starting with a letter.'];
    }
}
