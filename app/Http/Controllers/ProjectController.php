<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Http\Resources\ProjectResource;
use App\Models\Comment;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProjectController extends Controller
{
    /** Project issues page (list, filters and create). */
    public function show(Project $project): View
    {
        return view('projects.show', ['project' => self::present($project)->resolve()]);
    }

    public function index(): AnonymousResourceCollection
    {
        return ProjectResource::collection(self::withCounts(Project::query())->with('lead')->orderBy('name')->get());
    }

    public function store(ProjectRequest $request): JsonResponse
    {
        return self::present(Project::create($request->validated()))->response()->setStatusCode(201);
    }

    public function update(ProjectRequest $request, Project $project): ProjectResource
    {
        $project->update($request->validated());

        return self::present($project);
    }

    /** Issues (and their comments) go with the project. */
    public function destroy(Project $project): Response
    {
        DB::transaction(function () use ($project) {
            Comment::where('commentable_type', 'issue')->whereIn('commentable_id', $project->issues()->select('id'))->delete();
            $project->delete();
        });

        return response()->noContent();
    }

    /** Total and unresolved (status not "done") issue counts. */
    private static function withCounts(Builder $query): Builder
    {
        return $query->withCount(['issues', 'issues as open_issues_count' => fn (Builder $q) => $q->whereHas('status', fn (Builder $s) => $s->where('is_done', false))]);
    }

    private static function present(Project $project): ProjectResource
    {
        $fresh = self::withCounts(Project::whereKey($project->id))->with('lead')->firstOrFail();

        return ProjectResource::make($fresh);
    }
}
