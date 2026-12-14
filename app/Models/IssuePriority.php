<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** Issue urgency. Higher rank = more urgent; icon is a Font Awesome name, color a hex value. */
#[Fillable(['name', 'rank', 'icon', 'color'])]
class IssuePriority extends Model
{
    protected function casts(): array
    {
        return ['rank' => 'integer'];
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class, 'priority_id');
    }
}
