<?php

namespace Database\Seeders;

use App\Enums\Appearance;
use App\Models\Department;
use App\Models\Level;
use App\Models\Position;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed a small organisation so every page of the sample has data to show.
     * Everything here is ordinary data: it can be edited or extended through the UI afterwards.
     */
    public function run(): void
    {
        $departments = collect([
            ['code' => 'ENG', 'name' => 'Engineering', 'appearance' => Appearance::Primary, 'description' => 'Builds and runs the product.'],
            ['code' => 'DES', 'name' => 'Design', 'appearance' => Appearance::Help, 'description' => 'Product, brand and research.'],
            ['code' => 'FIN', 'name' => 'Finance', 'appearance' => Appearance::Success, 'description' => 'Accounting, payroll and treasury.'],
            ['code' => 'HR', 'name' => 'People', 'appearance' => Appearance::Warning, 'description' => 'Hiring, onboarding and culture.'],
            ['code' => 'SUP', 'name' => 'Support', 'appearance' => Appearance::Default, 'description' => 'Customer success and help desk.'],
            ['code' => 'OPS', 'name' => 'Operations', 'appearance' => Appearance::Danger, 'description' => 'Facilities and IT operations.', 'is_active' => false],
        ])->map(fn (array $attributes) => Department::create($attributes));

        $levels = collect([
            ['name' => 'Associate', 'appearance' => Appearance::Subtle],
            ['name' => 'Specialist', 'appearance' => Appearance::Default],
            ['name' => 'Senior', 'appearance' => Appearance::Primary],
            ['name' => 'Lead', 'appearance' => Appearance::Help],
            ['name' => 'Manager', 'appearance' => Appearance::Success],
        ])->map(fn (array $attributes, int $rank) => Level::create($attributes + ['rank' => $rank * 10]));

        $positions = $departments->flatMap(fn (Department $department) => $levels->map(
            fn (Level $level) => Position::create([
                'department_id' => $department->id,
                'level_id' => $level->id,
                'title' => "{$department->name} {$level->name}",
            ])
        ));

        User::factory()->create([
            'username' => config('app.demo.username'),
            'first_name' => 'Admin',
            'last_name' => 'User',
            'email' => config('app.demo.email'),
            'password' => config('app.demo.password'),
            'status' => true,
            'department_id' => $departments->first()->id,
            'position_id' => $positions->first()->id,
            'last_accessed_at' => now(),
        ]);

        User::factory(240)->make()->each(function (User $user) use ($positions) {
            $position = $positions->random();
            $user->department_id = $position->department_id;
            $user->position_id = $position->id;
            $user->save();
        });

        $this->call(WorkspaceSeeder::class);
    }
}
