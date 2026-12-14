<?php

namespace App\Models;

use App\Enums\Appearance;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A workflow step (To Do, In Progress, …). Ordered by position; is_done marks resolved states. */
#[Fillable(['name', 'position', 'appearance', 'is_done'])]
class IssueStatus extends Model
{
    protected function casts(): array
    {
        return [
            'position' => 'integer',
            'appearance' => Appearance::class,
            'is_done' => 'boolean',
        ];
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class, 'status_id');
    }
}
