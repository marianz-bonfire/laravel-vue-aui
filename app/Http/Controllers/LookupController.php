<?php

namespace App\Http\Controllers;

use App\Enums\Appearance;
use App\Models\Department;
use App\Models\Issue;
use App\Models\IssuePriority;
use App\Models\IssueStatus;
use App\Models\Level;
use App\Models\Position;
use App\Models\Project;
use App\Models\Space;
use App\Models\User;
use Illuminate\Http\JsonResponse;

/**
 * Options for every select / filter in the UI, in one { value, label } shape.
 * Open-ended values (gender, country) come from the data itself, so they grow with it.
 */
class LookupController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $distinct = fn (string $column) => User::query()
            ->whereNotNull($column)->distinct()->orderBy($column)->pluck($column)
            ->map(fn ($value) => ['value' => $value, 'label' => $value]);

        return response()->json([
            'appearances' => Appearance::options(),
            'departments' => Department::orderBy('name')->get(['id', 'name', 'appearance'])
                ->map(fn (Department $d) => ['value' => $d->id, 'label' => $d->name, 'appearance' => $d->appearance]),
            'levels' => Level::orderBy('rank')->get(['id', 'name', 'appearance'])
                ->map(fn (Level $l) => ['value' => $l->id, 'label' => $l->name, 'appearance' => $l->appearance]),
            'positions' => Position::orderBy('title')->get(['id', 'title', 'department_id'])
                ->map(fn (Position $p) => ['value' => $p->id, 'label' => $p->title, 'department_id' => $p->department_id]),
            'genders' => $distinct('gender'),
            'countries' => $distinct('country'),
            'statuses' => [
                ['value' => true, 'label' => __('label.active')],
                ['value' => false, 'label' => __('label.inactive')],
            ],
            'spaces' => Space::orderBy('name')->get()
                ->map(fn (Space $s) => ['value' => $s->id, 'label' => $s->name, 'appearance' => $s->appearance, 'key' => $s->key, 'url' => route('spaces.show', $s, absolute: false)]),
            'projects' => Project::orderBy('name')->get()
                ->map(fn (Project $p) => ['value' => $p->id, 'label' => $p->name, 'appearance' => $p->appearance, 'key' => $p->key, 'url' => route('projects.show', $p, absolute: false)]),
            'issue_statuses' => IssueStatus::orderBy('position')->get()
                ->map(fn (IssueStatus $s) => ['value' => $s->id, 'label' => $s->name, 'appearance' => $s->appearance, 'is_done' => $s->is_done]),
            'issue_priorities' => IssuePriority::orderByDesc('rank')->get()
                ->map(fn (IssuePriority $p) => ['value' => $p->id, 'label' => $p->name, 'icon' => $p->icon, 'color' => $p->color]),
            // Labels are free-form tags on issues: the options are whatever is in use.
            'labels' => Issue::whereNotNull('labels')->pluck('labels')->flatten()->unique()->sort()->values()
                ->map(fn (string $label) => ['value' => $label, 'label' => $label]),
        ]);
    }
}
