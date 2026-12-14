<?php

namespace App\Models;

use App\Enums\Appearance;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An issue-tracking project (pages are addressed by key: /projects/PF). */
#[Fillable(['key', 'name', 'description', 'appearance', 'lead_id'])]
class Project extends Model
{
    protected function casts(): array
    {
        return ['appearance' => Appearance::class];
    }


    public function lead(): BelongsTo
    {
        return $this->belongsTo(User::class, 'lead_id');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(Issue::class);
    }
}
