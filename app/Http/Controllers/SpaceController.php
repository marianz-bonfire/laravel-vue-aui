<?php

namespace App\Http\Controllers;

use App\Http\Requests\SpaceRequest;
use App\Http\Resources\SpaceResource;
use App\Models\Space;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SpaceController extends Controller
{
    /** A space opens on its home page; an empty space shows the "create the first page" state. */
    public function show(Space $space): RedirectResponse|View
    {
        if ($home = $space->homePage()) {
            return to_route('pages.show', [$space, $home]);
        }

        return view('docs.show', PageController::viewData($space, null));
    }

    public function index(): AnonymousResourceCollection
    {
        return SpaceResource::collection(Space::withCount('pages')->orderBy('name')->get());
    }

    /** A new space starts with an "Overview" home page so it is never empty. */
    public function store(SpaceRequest $request): SpaceResource
    {
        $space = DB::transaction(function () use ($request) {
            $space = Space::create($request->validated());
            $space->pages()->create([
                'title' => 'Overview',
                'body' => "# {$space->name}\n\n".($space->description ?: 'Welcome to this space.'),
                'author_id' => $request->user()->id,
                'editor_id' => $request->user()->id,
            ]);

            return $space;
        });

        return SpaceResource::make($space->loadCount('pages'));
    }

    public function update(SpaceRequest $request, Space $space): SpaceResource
    {
        $space->update($request->validated());

        return SpaceResource::make($space->loadCount('pages'));
    }

    /** Pages (and their comments and likes) go with the space. */
    public function destroy(Space $space): Response
    {
        DB::transaction(function () use ($space) {
            PageController::deleteComments($space->pages()->pluck('id')->all());
            $space->delete();
        });

        return response()->noContent();
    }

    /** Page tree of a space (the docs sidebar reloads it after creating, moving or deleting a page). */
    public function tree(Space $space): array
    {
        return $space->tree();
    }
}
