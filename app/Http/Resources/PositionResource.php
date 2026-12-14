<?php

namespace App\Http\Resources;

use App\Models\Position;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Position */
class PositionResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'title' => $this->title,
            'department_id' => $this->department_id,
            'level_id' => $this->level_id,
            'department' => DepartmentResource::make($this->whenLoaded('department')),
            'level' => LevelResource::make($this->whenLoaded('level')),
            'users_count' => $this->whenCounted('users'),
        ];
    }
}
