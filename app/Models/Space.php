<?php

namespace App\Models;

use App\Enums\Appearance;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** A knowledge-base space: a named tree of pages (pages are addressed by key: /spaces/DOCS). */
#[Fillable(['key', 'name', 'description', 'appearance'])]
class Space extends Model
{
    protected function casts(): array
    {
        return ['appearance' => Appearance::class];
    }


    public function pages(): HasMany
    {
        return $this->hasMany(Page::class);
    }

    /**
     * The whole page tree in one query: [{ id, title, url, children: [...] }], siblings by position.
     *
     * @return list<array{id: int, title: string, url: string, children: array}>
     */
    public function tree(): array
    {
        $byParent = $this->pages()->orderBy('position')->orderBy('id')->get(['id', 'parent_id', 'title'])->groupBy('parent_id');

        $build = function (?int $parentId) use (&$build, $byParent): array {
            return ($byParent->get($parentId ?? '') ?? collect())->map(fn (Page $page) => [
                'id' => $page->id,
                'title' => $page->title,
                'url' => route('pages.show', [$this, $page->id], absolute: false),
                'children' => $build($page->id),
            ])->values()->all();
        };

        return $build(null);
    }

    /** The page a space opens on: its first top-level page. */
    public function homePage(): ?Page
    {
        return $this->pages()->whereNull('parent_id')->orderBy('position')->orderBy('id')->first();
    }
}
