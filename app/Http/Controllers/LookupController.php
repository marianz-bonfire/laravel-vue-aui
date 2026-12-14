<?php

namespace App\Http\Controllers;

use App\Enums\Appearance;
use App\Models\Department;
use App\Models\Level;
use App\Models\Position;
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
        ]);
    }
}
