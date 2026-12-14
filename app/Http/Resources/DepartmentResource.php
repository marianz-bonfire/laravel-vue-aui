<?php

namespace App\Http\Resources;

use App\Models\Department;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Department */
class DepartmentResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'code' => $this->code,
            'name' => $this->name,
            'description' => $this->description,
            'appearance' => $this->appearance,
            'is_active' => $this->is_active,
            'users_count' => $this->whenCounted('users'),
            'positions_count' => $this->whenCounted('positions'),
            'updated_at' => $this->updated_at,
        ];
    }
}
