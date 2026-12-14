<?php

namespace App\Http\Resources;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin User */
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'username' => $this->username,
            'first_name' => $this->first_name,
            'last_name' => $this->last_name,
            'name' => $this->name,
            'email' => $this->email,
            'avatar_url' => $this->avatar_url,
            'gender' => $this->gender,
            'country' => $this->country,
            'address' => $this->address,
            'status' => $this->status,
            'department_id' => $this->department_id,
            'position_id' => $this->position_id,
            'department' => DepartmentResource::make($this->whenLoaded('department')),
            'position' => PositionResource::make($this->whenLoaded('position')),
            'last_accessed_at' => $this->last_accessed_at,
            'created_at' => $this->created_at,
        ];
    }
}
