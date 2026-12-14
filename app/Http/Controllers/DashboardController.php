<?php

namespace App\Http\Controllers;

use App\Enums\Appearance;
use App\Http\Resources\DepartmentResource;
use App\Http\Resources\UserResource;
use App\Models\Department;
use App\Models\Position;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        $users = User::count();
        $active = User::where('status', true)->count();

        return response()->json([
            'users_total' => $users,
            // KPI cards, fully described here so the page only renders them.
            'cards' => [
                $this->card('users', $users, 'users', Appearance::Primary),
                $this->card('active', $active, 'user-check', Appearance::Success),
                $this->card('inactive', $users - $active, 'user-slash', Appearance::Danger),
                $this->card('departments', Department::count(), 'sitemap', Appearance::Help),
                $this->card('positions', Position::count(), 'briefcase', Appearance::Warning),
            ],
            'departments' => DepartmentResource::collection(
                Department::withCount('users')->orderByDesc('users_count')->get()
            ),
            'recent' => UserResource::collection(
                User::with('department')->whereNotNull('last_accessed_at')->latest('last_accessed_at')->limit(8)->get()
            ),
        ]);
    }

    /** @return array{key: string, label: string, value: int, icon: string, appearance: Appearance} */
    private function card(string $key, int $value, string $icon, Appearance $appearance): array
    {
        return ['key' => $key, 'label' => __("label.{$key}"), 'value' => $value, 'icon' => $icon, 'appearance' => $appearance];
    }
}
