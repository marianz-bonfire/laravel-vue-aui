<?php

namespace App\Http\Resources;

use App\Models\Project;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Project */
class ProjectResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'key' => $this->key,
            'name' => $this->name,
            'description' => $this->description,
            'appearance' => $this->appearance,
            'lead_id' => $this->lead_id,
            'lead' => PersonResource::make($this->whenLoaded('lead')),
            'issues_count' => $this->whenCounted('issues'),
            'open_issues_count' => $this->whenHas('open_issues_count'),
            'url' => route('projects.show', $this->resource, absolute: false),
            'updated_at' => $this->updated_at,
        ];
    }
}
