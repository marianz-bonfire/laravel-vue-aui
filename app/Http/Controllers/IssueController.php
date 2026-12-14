<?php

namespace App\Http\Controllers;

use App\Http\Requests\IssueRequest;
use App\Http\Resources\IssueResource;
use App\Models\Comment;
use App\Models\Issue;
use App\Models\IssueStatus;
use App\Models\Project;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class IssueController extends Controller
{
    private const RELATIONS = ['project', 'status', 'priority', 'assignee', 'reporter'];

    /** Issue view: /projects/RN/issues/8. */
    public function show(Project $project, int $number): View
    {
        $issue = $project->issues()->where('number', $number)->firstOrFail();

        return view('issues.show', ['issue' => self::present($issue)->resolve()]);
    }

    /**
     * Issues of one project, filtered on the server.
     * Query: project_id (required), status_id[], assignee_id[] ("me" = signed-in user), priority_id[], label, search, open.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'project_id' => ['required', 'integer', 'exists:projects,id'],
            'status_id' => ['nullable', 'array'],
            'status_id.*' => ['integer'],
            'priority_id' => ['nullable', 'array'],
            'priority_id.*' => ['integer'],
            'assignee_id' => ['nullable', 'array'],
            'assignee_id.*' => ['string'],
            'label' => ['nullable', 'string', 'max:30'],
            'search' => ['nullable', 'string', 'max:100'],
            'open' => ['nullable', 'boolean'],
        ]);

        $query = Issue::with(self::RELATIONS)->withCount('comments')->where('project_id', $validated['project_id']);

        if ($ids = $validated['status_id'] ?? null) {
            $query->whereIn('status_id', $ids);
        }
        if ($ids = $validated['priority_id'] ?? null) {
            $query->whereIn('priority_id', $ids);
        }
        if ($ids = $validated['assignee_id'] ?? null) {
            $ids = array_map(fn ($id) => $id === 'me' ? $request->user()->id : (int) $id, $ids);
            $query->whereIn('assignee_id', $ids);
        }
        if ($label = $validated['label'] ?? null) {
            $query->whereJsonContains('labels', $label);
        }
        if ($search = $validated['search'] ?? null) {
            // Title text, or an issue key / number ("RN-8", "8").
            $number = preg_match('/(?:^|-)(\d+)$/', trim($search), $m) ? (int) $m[1] : null;
            $query->where(fn (Builder $q) => $q->where('title', 'like', "%{$search}%")
                ->when($number, fn (Builder $q) => $q->orWhere('number', $number)));
        }
        if ($request->boolean('open')) {
            $query->whereHas('status', fn (Builder $q) => $q->where('is_done', false));
        }

        return IssueResource::collection($query->orderByDesc('number')->get());
    }

    /** New issues get the next project number, the first workflow status and the signed-in reporter. */
    public function store(IssueRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['status_id'] ??= IssueStatus::orderBy('position')->value('id');
        $data['reporter_id'] ??= $request->user()->id;

        $issue = Issue::createNumbered($data);
        $issue->watchers()->attach($request->user()->id);

        return self::present($issue)->response()->setStatusCode(201);
    }

    public function update(IssueRequest $request, Issue $issue): IssueResource
    {
        $issue->update($request->validated());

        return self::present($issue);
    }

    public function destroy(Issue $issue): JsonResponse
    {
        $project = $issue->project;

        DB::transaction(function () use ($issue) {
            Comment::where('commentable_type', 'issue')->where('commentable_id', $issue->id)->delete();
            $issue->delete();
        });

        return response()->json(['redirect' => route('projects.show', $project, absolute: false)]);
    }

    public function watch(Request $request, Issue $issue): IssueResource
    {
        $issue->watchers()->syncWithoutDetaching([$request->user()->id]);

        return self::present($issue);
    }

    public function unwatch(Request $request, Issue $issue): IssueResource
    {
        $issue->watchers()->detach($request->user()->id);

        return self::present($issue);
    }

    private static function present(Issue $issue): IssueResource
    {
        $userId = request()->user()?->id;

        return IssueResource::make(
            $issue->load([...self::RELATIONS, 'comments.user'])
                ->loadCount('watchers')
                ->loadExists(['watchers as watching' => fn ($q) => $q->whereKey($userId)])
        );
    }
}
