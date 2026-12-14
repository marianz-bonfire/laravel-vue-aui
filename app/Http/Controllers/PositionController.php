<?php

namespace App\Http\Controllers;

use App\Http\Requests\PositionRequest;
use App\Http\Resources\PositionResource;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;

class PositionController extends Controller
{
    private const RELATIONS = ['department', 'level'];

    public function index(): AnonymousResourceCollection
    {
        return PositionResource::collection(
            Position::with(self::RELATIONS)->withCount('users')->orderBy('department_id')->orderBy('id')->get()
        );
    }

    public function store(PositionRequest $request): PositionResource
    {
        return $this->present(Position::create($request->validated()));
    }

    public function update(PositionRequest $request, Position $position): PositionResource
    {
        $position->update($request->validated());

        // Members whose department no longer matches the position lose it.
        User::where('position_id', $position->id)
            ->where('department_id', '!=', $position->department_id)
            ->update(['position_id' => null]);

        return $this->present($position);
    }

    public function destroy(Position $position): Response
    {
        DB::transaction(function () use ($position) {
            User::where('position_id', $position->id)->update(['position_id' => null]);
            $position->delete();
        });

        return response()->noContent();
    }

    private function present(Position $position): PositionResource
    {
        return PositionResource::make($position->load(self::RELATIONS)->loadCount('users'));
    }
}
