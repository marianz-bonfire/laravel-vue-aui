<?php

namespace App\Http\Requests;

use App\Enums\Appearance;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class DepartmentRequest extends FormRequest
{
    public function rules(): array
    {
        $department = $this->route('department');

        return [
            'code' => ['required', 'string', 'max:10', Rule::unique('departments')->ignore($department)],
            'name' => ['required', 'string', 'max:100', Rule::unique('departments')->ignore($department)],
            'description' => ['nullable', 'string', 'max:255'],
            'appearance' => ['required', Rule::enum(Appearance::class)],
            'is_active' => ['boolean'],
        ];
    }
}
