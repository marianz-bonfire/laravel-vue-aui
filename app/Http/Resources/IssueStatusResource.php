<?php

namespace App\Http\Resources;

use App\Models\IssueStatus;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin IssueStatus */
class IssueStatusResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'position' => $this->position,
            'appearance' => $this->appearance,
            'is_done' => $this->is_done,
            'issues_count' => $this->whenCounted('issues'),
        ];
    }
}
