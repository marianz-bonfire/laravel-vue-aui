<?php

namespace App\Http\Requests;

use App\Enums\Appearance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class LevelRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('levels')->ignore($this->route('level'))],
            'rank' => ['required', 'integer', 'min:0', 'max:1000'],
            'appearance' => ['required', Rule::enum(Appearance::class)],
        ];
    }
}
