<?php

namespace App\Http\Controllers;

use App\Http\Requests\IssuePriorityRequest;
use App\Http\Resources\IssuePriorityResource;
use App\Models\IssuePriority;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class IssuePriorityController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return IssuePriorityResource::collection(IssuePriority::withCount('issues')->orderByDesc('rank')->get());
    }

    public function store(IssuePriorityRequest $request): IssuePriorityResource
    {
        return IssuePriorityResource::make(IssuePriority::create($request->validated())->loadCount('issues'));
    }

    public function update(IssuePriorityRequest $request, IssuePriority $priority): IssuePriorityResource
    {
        $priority->update($request->validated());

        return IssuePriorityResource::make($priority->loadCount('issues'));
    }

    /** Issues keep existing without a priority (nulled by the foreign key). */
    public function destroy(IssuePriority $priority): Response
    {
        $priority->delete();

        return response()->noContent();
    }
}
