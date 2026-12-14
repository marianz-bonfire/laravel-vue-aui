<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;

/** A knowledge-base page. Pages nest through parent_id; deleting a page deletes its subtree. */
#[Fillable(['space_id', 'parent_id', 'title', 'body', 'position', 'author_id', 'editor_id'])]
class Page extends Model
{
    protected function casts(): array
    {
        return ['position' => 'integer'];
    }

    public function space(): BelongsTo
    {
        return $this->belongsTo(Space::class);
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('position')->orderBy('id');
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function editor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'editor_id');
    }

    public function likes(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'page_likes')->withPivot('created_at');
    }

    public function comments(): MorphMany
    {
        return $this->morphMany(Comment::class, 'commentable')->oldest();
    }

    /** Ids of this page and every page below it (used to refuse moving a page under itself). */
    public function subtreeIds(): array
    {
        $ids = [$this->id];
        $frontier = [$this->id];

        while ($frontier) {
            $frontier = self::whereIn('parent_id', $frontier)->pluck('id')->all();
            $ids = [...$ids, ...$frontier];
        }

        return $ids;
    }

    /** Ancestors from the root down to the direct parent (breadcrumbs). */
    public function ancestors(): array
    {
        $chain = [];
        $page = $this->parent;

        while ($page) {
            array_unshift($chain, $page);
            $page = $page->parent;
        }

        return $chain;
    }
}
