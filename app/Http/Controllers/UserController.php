<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\View\View;

class UserController extends Controller
{
    private const RELATIONS = ['department', 'position.level'];

    /** Columns the data table may sort on. */
    private const SORTABLE = ['id', 'username', 'first_name', 'last_name', 'email', 'gender', 'country', 'status', 'last_accessed_at', 'created_at'];

    /** Filter field => how it is applied. */
    private const FILTERS = [
        'first_name' => 'like', 'last_name' => 'like', 'email' => 'like', 'country' => 'like', 'username' => 'like',
        'gender' => 'in', 'department_id' => 'in', 'position_id' => 'in',
        'status' => 'boolean',
        'last_accessed_at' => 'date',
    ];

    /** Columns covered by the global search box. */
    private const SEARCHABLE = ['first_name', 'last_name', 'email', 'username', 'country'];

    public function show(User $user): View
    {
        return view('users.detail', ['user' => UserResource::make($user->load(self::RELATIONS))->resolve()]);
    }

    /**
     * Server-side source for the users data table.
     * Query: search, filters[field]=value|[values], sort[n][field|order], page, per_page.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'filters' => ['nullable', 'array'],
            'sort' => ['nullable', 'array'],
            'sort.*.field' => ['required_with:sort', 'string'],
            'sort.*.order' => ['required_with:sort', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $query = User::query()->with(self::RELATIONS);

        if ($search = $validated['search'] ?? null) {
            $query->where(function (Builder $q) use ($search) {
                foreach (self::SEARCHABLE as $column) {
                    $q->orWhere($column, 'like', "%{$search}%");
                }
            });
        }

        foreach (array_intersect_key($validated['filters'] ?? [], self::FILTERS) as $field => $value) {
            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            match (self::FILTERS[$field]) {
                'like' => is_string($value) ? $query->where($field, 'like', "%{$value}%") : null,
                'in' => $query->whereIn($field, (array) $value),
                'boolean' => $query->whereIn($field, array_map(fn ($v) => filter_var($v, FILTER_VALIDATE_BOOLEAN), (array) $value)),
                'date' => $query->whereDate($field, $value),
            };
        }

        $sorts = collect($validated['sort'] ?? [])->filter(fn ($s) => in_array($s['field'], self::SORTABLE, true));
        $sorts->each(fn ($s) => $query->orderBy($s['field'], $s['order']));
        $query->orderBy('id'); // stable paging

        return UserResource::collection($query->paginate($validated['per_page'] ?? 15));
    }

    public function store(UserRequest $request): JsonResponse
    {
        $user = User::create($request->validated());

        return UserResource::make($user->load(self::RELATIONS))->response()->setStatusCode(201);
    }

    public function update(UserRequest $request, User $user): UserResource
    {
        $user->update($request->validated());

        return UserResource::make($user->load(self::RELATIONS));
    }

    public function destroy(Request $request, User $user): Response
    {
        abort_if($user->is($request->user()), 422, 'You cannot delete your own account.');
        $user->delete();

        return response()->noContent();
    }

    /** Bulk delete. The signed-in user is never deleted. */
    public function destroyMany(Request $request): JsonResponse
    {
        $ids = collect($request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ])['ids'])->map(fn ($id) => (int) $id)->reject(fn (int $id) => $id === $request->user()->id);

        return response()->json(['deleted' => User::whereIn('id', $ids)->delete()]);
    }
}
