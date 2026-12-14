<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Create: project_id and title are required. Update: every field is optional, so the issue view
 * can PATCH a single field (status, assignee, …) inline.
 */
class IssueRequest extends FormRequest
{
    public function rules(): array
    {
        $update = $this->route('issue') !== null;

        return [
            'project_id' => $update ? ['prohibited'] : ['required', 'integer', 'exists:projects,id'],
            'title' => [$update ? 'sometimes' : 'required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:100000'],
            'status_id' => ['sometimes', 'integer', 'exists:issue_statuses,id'],
            'priority_id' => ['nullable', 'integer', 'exists:issue_priorities,id'],
            'assignee_id' => ['nullable', 'integer', 'exists:users,id'],
            'reporter_id' => ['nullable', 'integer', 'exists:users,id'],
            'labels' => ['nullable', 'array', 'max:10'],
            'labels.*' => ['string', 'max:30', 'distinct', 'regex:/^[\pL\pN._-]+$/u'],
            'due_date' => ['nullable', 'date'],
            'estimate' => ['nullable', 'integer', 'min:0', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return ['labels.*.regex' => 'Labels are single words (letters, digits, dot, dash or underscore).'];
    }
}
