<?php

namespace App\Http\Requests;

use App\Providers\AppServiceProvider;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

class CommentRequest extends FormRequest
{
    public function rules(): array
    {
        $create = $this->route('comment') === null;

        return [
            'commentable_type' => $create ? ['required', Rule::in(AppServiceProvider::COMMENTABLE)] : ['prohibited'],
            'commentable_id' => $create ? ['required', 'integer'] : ['prohibited'],
            'body' => ['required', 'string', 'max:5000'],
        ];
    }

    public function after(): array
    {
        return [
            function (Validator $validator) {
                if ($this->route('comment') === null && ! $validator->errors()->any() && ! $this->commentable()) {
                    $validator->errors()->add('commentable_id', 'The item you are commenting on no longer exists.');
                }
            },
        ];
    }

    /** The entity being commented on, resolved through the morph map. */
    public function commentable(): ?Model
    {
        $class = Relation::getMorphedModel((string) $this->input('commentable_type'));

        return $class ? $class::find($this->integer('commentable_id')) : null;
    }
}
