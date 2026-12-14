<?php

namespace App\Http\Requests;

use App\Enums\Appearance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class IssueStatusRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50', Rule::unique('issue_statuses')->ignore($this->route('status'))],
            'position' => ['required', 'integer', 'min:0', 'max:1000'],
            'appearance' => ['required', Rule::enum(Appearance::class)],
            'is_done' => ['boolean'],
        ];
    }
}
