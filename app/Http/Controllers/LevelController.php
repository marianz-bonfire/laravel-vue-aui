<?php

namespace App\Http\Controllers;

use App\Http\Requests\LevelRequest;
use App\Http\Resources\LevelResource;
use App\Models\Level;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class LevelController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return LevelResource::collection(Level::withCount('positions')->orderBy('rank')->get());
    }

    public function store(LevelRequest $request): LevelResource
    {
        return LevelResource::make(Level::create($request->validated())->loadCount('positions'));
    }

    public function update(LevelRequest $request, Level $level): LevelResource
    {
        $level->update($request->validated());

        return LevelResource::make($level->loadCount('positions'));
    }

    /** Positions keep existing; their level_id is nulled by the FK. */
    public function destroy(Level $level): Response
    {
        $level->delete();

        return response()->noContent();
    }
}
