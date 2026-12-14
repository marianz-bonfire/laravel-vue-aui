<?php

namespace App\Http\Controllers;

use App\Http\Requests\IssueStatusRequest;
use App\Http\Resources\IssueStatusResource;
use App\Models\IssueStatus;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class IssueStatusController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return IssueStatusResource::collection(IssueStatus::withCount('issues')->orderBy('position')->get());
    }

    public function store(IssueStatusRequest $request): IssueStatusResource
    {
        return IssueStatusResource::make(IssueStatus::create($request->validated())->loadCount('issues'));
    }

    public function update(IssueStatusRequest $request, IssueStatus $status): IssueStatusResource
    {
        $status->update($request->validated());

        return IssueStatusResource::make($status->loadCount('issues'));
    }

    /** Every issue needs a status, so one still in use cannot be deleted (move its issues first). */
    public function destroy(IssueStatus $status): Response
    {
        $inUse = $status->issues()->count();
        abort_if($inUse > 0, 422, "{$inUse} issue(s) still use \"{$status->name}\". Move them to another status first.");
        abort_if(IssueStatus::count() === 1, 422, 'The workflow needs at least one status.');

        $status->delete();

        return response()->noContent();
    }
}
