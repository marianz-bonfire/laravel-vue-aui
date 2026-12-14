<?php

namespace App\Http\Requests;

use App\Models\Position;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\Validator;

/**
 * Create (POST) requires every field; update (PATCH) validates only the fields sent,
 * so the same rules serve the full edit form and single-field changes such as the status toggle.
 */
class UserRequest extends FormRequest
{
    public function rules(): array
    {
        $user = $this->route('user');
        $required = $user ? 'sometimes' : 'required';

        return [
            'username' => [$required, 'string', 'max:50', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('users')->ignore($user)],
            'first_name' => [$required, 'string', 'max:100'],
            'last_name' => [$required, 'string', 'max:100'],
            'email' => [$required, 'email', 'max:255', Rule::unique('users')->ignore($user)],
            'password' => [$user ? 'nullable' : 'required', Password::defaults()],
            'gender' => ['sometimes', 'nullable', 'string', 'max:20'],
            'country' => ['sometimes', 'nullable', 'string', 'max:100'],
            'address' => ['sometimes', 'nullable', 'string', 'max:255'],
            'status' => ['sometimes', 'boolean'],
            'department_id' => ['sometimes', 'nullable', 'integer', 'exists:departments,id'],
            'position_id' => ['sometimes', 'nullable', 'integer', 'exists:positions,id'],
        ];
    }

    /** A position must belong to the chosen department. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $positionId = $this->input('position_id', $this->route('user')?->position_id);
            $departmentId = $this->input('department_id', $this->route('user')?->department_id);

            if ($positionId && Position::whereKey($positionId)->value('department_id') !== (int) $departmentId) {
                $validator->errors()->add('position_id', 'The position does not belong to the selected department.');
            }
        }];
    }

    /** Never overwrite the password with an empty value on update. */
    public function validated($key = null, $default = null): mixed
    {
        $data = parent::validated($key, $default);

        if ($key === null && array_key_exists('password', $data) && blank($data['password'])) {
            unset($data['password']);
        }

        return $data;
    }
}
