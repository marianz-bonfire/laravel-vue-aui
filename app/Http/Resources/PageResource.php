<?php

namespace App\Http\Resources;

use App\Models\Page;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Page */
class PageResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'space_id' => $this->space_id,
            'parent_id' => $this->parent_id,
            'title' => $this->title,
            'body' => $this->body,
            'position' => $this->position,
            'author' => PersonResource::make($this->whenLoaded('author')),
            'editor' => PersonResource::make($this->whenLoaded('editor')),
            'likes_count' => $this->whenCounted('likes'),
            'liked' => $this->when(isset($this->liked), fn () => (bool) $this->liked),
            'comments' => CommentResource::collection($this->whenLoaded('comments')),
            'url' => route('pages.show', [$this->space, $this->id], absolute: false),
            'created_at' => $this->created_at,
            'updated_at' => $this->updated_at,
        ];
    }
}
