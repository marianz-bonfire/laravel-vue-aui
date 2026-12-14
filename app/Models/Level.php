<?php

namespace App\Models;

use App\Enums\Appearance;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'rank', 'appearance'])]
class Level extends Model
{
    protected function casts(): array
    {
        return [
            'rank' => 'integer',
            'appearance' => Appearance::class,
        ];
    }

    public function positions(): HasMany
    {
        return $this->hasMany(Position::class);
    }
}
