<?php

namespace App\Http\Controllers;

use App\Http\Requests\PageRequest;
use App\Http\Resources\PageResource;
use App\Http\Resources\SpaceResource;
use App\Models\Comment;
use App\Models\Page;
use App\Models\Space;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PageController extends Controller
{
    /** Docs view: the space, its page tree, the current page and its breadcrumb trail. */
    public function show(Space $space, Page $page): View
    {
        return view('docs.show', self::viewData($space, $page));
    }

    public static function viewData(Space $space, ?Page $page): array
    {
        return [
            'space' => SpaceResource::make($space)->resolve(),
            'tree' => $space->tree(),
            'page' => $page ? self::present($page)->resolve() : null,
            'ancestors' => $page ? array_map(fn (Page $p) => [
                'id' => $p->id,
                'title' => $p->title,
                'url' => route('pages.show', [$space, $p->id], absolute: false),
            ], $page->ancestors()) : [],
        ];
    }

    /** Pages are appended after their siblings; the author is the signed-in user. */
    public function store(PageRequest $request): PageResource
    {
        $data = $request->validated();
        $data['position'] ??= (int) Page::where('space_id', $data['space_id'])
            ->where('parent_id', $data['parent_id'] ?? null)->max('position') + 1;

        $page = Page::create([...$data, 'author_id' => $request->user()->id, 'editor_id' => $request->user()->id]);

        return self::present($page);
    }

    public function update(PageRequest $request, Page $page): PageResource
    {
        $page->update([...$request->validated(), 'editor_id' => $request->user()->id]);

        return self::present($page);
    }

    /** Deletes the page and everything below it; answers where to go next (parent, else the space). */
    public function destroy(Page $page): JsonResponse
    {
        $space = $page->space;
        $parent = $page->parent;

        DB::transaction(function () use ($page) {
            self::deleteComments($page->subtreeIds());
            $page->delete(); // children cascade through the parent_id foreign key
        });

        return response()->json([
            'redirect' => $parent
                ? route('pages.show', [$space, $parent->id], absolute: false)
                : route('spaces.show', $space, absolute: false),
        ]);
    }

    public function like(Request $request, Page $page): JsonResponse
    {
        $page->likes()->syncWithoutDetaching([$request->user()->id => ['created_at' => now()]]);

        return $this->likeState($request, $page);
    }

    public function unlike(Request $request, Page $page): JsonResponse
    {
        $page->likes()->detach($request->user()->id);

        return $this->likeState($request, $page);
    }

    /** Comments are polymorphic (no foreign key), so they are removed explicitly with their page. */
    public static function deleteComments(array $pageIds): void
    {
        Comment::where('commentable_type', 'page')->whereIn('commentable_id', $pageIds)->delete();
    }

    private function likeState(Request $request, Page $page): JsonResponse
    {
        return response()->json([
            'liked' => $page->likes()->whereKey($request->user()->id)->exists(),
            'likes_count' => $page->likes()->count(),
        ]);
    }

    private static function present(Page $page): PageResource
    {
        $userId = request()->user()?->id;

        return PageResource::make(
            $page->load(['space', 'author', 'editor', 'comments.user'])
                ->loadCount('likes')
                ->loadExists(['likes as liked' => fn ($q) => $q->whereKey($userId)])
        );
    }
}
