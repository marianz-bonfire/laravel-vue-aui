<?php

namespace App\Http\Resources;

use App\Models\IssuePriority;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin IssuePriority */
class IssuePriorityResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'rank' => $this->rank,
            'icon' => $this->icon,
            'color' => $this->color,
            'issues_count' => $this->whenCounted('issues'),
        ];
    }
}
