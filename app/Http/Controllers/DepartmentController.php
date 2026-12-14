<?php

namespace App\Http\Controllers;

use App\Http\Requests\DepartmentRequest;
use App\Http\Resources\DepartmentResource;
use App\Models\Department;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class DepartmentController extends Controller
{
    private const COUNTS = ['users', 'positions'];

    public function index(): AnonymousResourceCollection
    {
        return DepartmentResource::collection(Department::withCount(self::COUNTS)->orderBy('name')->get());
    }

    public function store(DepartmentRequest $request): DepartmentResource
    {
        return DepartmentResource::make(Department::create($request->validated())->loadCount(self::COUNTS));
    }

    public function update(DepartmentRequest $request, Department $department): DepartmentResource
    {
        $department->update($request->validated());

        return DepartmentResource::make($department->loadCount(self::COUNTS));
    }

    public function destroy(Department $department): Response
    {
        DB::transaction(function () use ($department) {
            // users.department_id has no FK constraint, so detach members explicitly.
            User::where('department_id', $department->id)->update(['department_id' => null, 'position_id' => null]);
            $department->delete();
        });

        return response()->noContent();
    }
}
