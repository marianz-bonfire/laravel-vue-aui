<?php

namespace App\Http\Requests;

use App\Enums\Appearance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SpaceRequest extends FormRequest
{
    /** Keys appear in URLs (/spaces/DOCS): upper-case letters and digits. */
    public const KEY_PATTERN = '/^[A-Z][A-Z0-9]{1,9}$/';

    protected function prepareForValidation(): void
    {
        if (is_string($this->key)) {
            $this->merge(['key' => strtoupper(trim($this->key))]);
        }
    }

    public function rules(): array
    {
        $space = $this->route('space');

        return [
            'key' => ['required', 'string', 'regex:'.self::KEY_PATTERN, Rule::unique('spaces')->ignore($space)],
            'name' => ['required', 'string', 'max:100', Rule::unique('spaces')->ignore($space)],
            'description' => ['nullable', 'string', 'max:255'],
            'appearance' => ['required', Rule::enum(Appearance::class)],
        ];
    }

    public function messages(): array
    {
        return ['key.regex' => 'The key must be 2–10 upper-case letters or digits, starting with a letter.'];
    }
}
