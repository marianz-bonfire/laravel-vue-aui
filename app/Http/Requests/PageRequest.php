<?php

namespace App\Http\Requests;

use App\Models\Page;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class PageRequest extends FormRequest
{
    public function rules(): array
    {
        /** @var Page|null $page */
        $page = $this->route('page');
        $spaceId = $page?->space_id ?? $this->integer('space_id');

        return [
            // A page never changes space; on update the space comes from the page itself.
            'space_id' => $page ? ['prohibited'] : ['required', 'integer', 'exists:spaces,id'],
            'parent_id' => ['nullable', 'integer', Rule::exists('pages', 'id')->where('space_id', $spaceId)],
            'title' => [$page ? 'sometimes' : 'required', 'string', 'max:255'],
            'body' => ['nullable', 'string', 'max:200000'],
            'position' => ['nullable', 'integer', 'min:0'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                $page = $this->route('page');
                if ($page && $this->filled('parent_id') && in_array($this->integer('parent_id'), $page->subtreeIds(), true)) {
                    $validator->errors()->add('parent_id', 'A page cannot be moved under itself or one of its children.');
                }
            },
        ];
    }
}
