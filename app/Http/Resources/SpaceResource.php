<?php

namespace App\Http\Resources;

use App\Models\Space;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Space */
class SpaceResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'name' => $this->name,
            'description' => $this->description,
            'appearance' => $this->appearance,
            'pages_count' => $this->whenCounted('pages'),
            'url' => route('spaces.show', $this->resource, absolute: false),
            'updated_at' => $this->updated_at,
        ];
    }
}
