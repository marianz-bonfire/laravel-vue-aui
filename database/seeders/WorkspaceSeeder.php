<?php

namespace Database\Seeders;

use App\Enums\Appearance;
use App\Models\Issue;
use App\Models\IssuePriority;
use App\Models\IssueStatus;
use App\Models\Page;
use App\Models\Project;
use App\Models\Space;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

/**
 * Sample knowledge base and issue tracker. Everything is ordinary data: statuses, priorities,
 * spaces, pages, projects and issues can all be edited or extended through the UI.
 */
class WorkspaceSeeder extends Seeder
{
    public function run(): void
    {
        $users = User::orderBy('id')->limit(40)->get();
        $admin = $users->first();

        $this->seedDocs($users, $admin);
        $this->seedIssues($users, $admin);
    }

    private function seedDocs(Collection $users, User $admin): void
    {
        $docs = Space::create(['key' => 'DOCS', 'name' => 'Reference Docs', 'appearance' => Appearance::Primary, 'description' => 'How services are described, deployed and identified.']);
        $handbook = Space::create(['key' => 'HB', 'name' => 'Team Handbook', 'appearance' => Appearance::Success, 'description' => 'How we work: rituals, onboarding and support.']);

        $tree = [
            [$docs, [
                ['Service descriptor introduction', self::DESCRIPTOR, []],
                ['Environment-level settings', self::ENVIRONMENTS, []],
                ['Service identification', "Every service is identified by three fields.\n\n- **Name**: unique, lower-case, used in URLs.\n- **Description**: one sentence shown in the catalogue.\n- **Organisation**: the team that owns it.", [
                    ['Name', "The name must be unique across the platform.\n\n```yaml\nname: my-service-name\n```\n\nUse lower-case letters, digits and dashes only.", []],
                    ['Description', "A single sentence explaining what the service does.\n\n```yaml\ndescription: Resizes and caches product images.\n```", []],
                    ['Organisation', "The owning team receives alerts and approves changes.\n\n```yaml\norganisation: platform-team\n```", []],
                ]],
                ['Links', "Links point at the artifacts a service is built from.", [
                    ['Binary', "The container image to deploy.\n\n```yaml\nlinks:\n  binary:\n    name: registry.example.com/team/my-service-name\n    type: docker\n    tag: \"\${ARTIFACT_VERSION}\"\n```", []],
                ]],
            ]],
            [$handbook, [
                ['Welcome', "# Welcome to the team\n\nThis handbook explains how we plan, build and support our products.\n\n1. Read **Onboarding** during your first week.\n2. Join the *daily stand-up* at 09:30.\n3. Ask anything in the team channel.", [
                    ['Onboarding checklist', "- Get a laptop and accounts\n- Pair with your buddy for a week\n- Ship a small change to production\n- Book 1:1s with your manager", []],
                ]],
                ['Rituals', "We keep meetings short.\n\n| Ritual | When | Length |\n|---|---|---|\n| Stand-up | Daily, 09:30 | 15 min |\n| Planning | Every two weeks | 1 h |\n| Retro | End of each sprint | 45 min |", []],
                ['Support rotation', "One engineer is on support each week. Escalations go to the team lead.\n\n> If production is down, page the on-call engineer first.", []],
            ]],
        ];

        foreach ($tree as [$space, $pages]) {
            $this->createPages($space, $pages, null, $users, $admin);
        }
    }

    private function createPages(Space $space, array $pages, ?Page $parent, Collection $users, User $admin): void
    {
        foreach ($pages as $position => [$title, $body, $children]) {
            $author = $position === 0 ? $admin : $users->random();
            $page = Page::create([
                'space_id' => $space->id,
                'parent_id' => $parent?->id,
                'title' => $title,
                'body' => $body,
                'position' => $position,
                'author_id' => $author->id,
                'editor_id' => $users->random()->id,
            ]);

            $page->likes()->attach($users->random(random_int(0, 6))->pluck('id')->mapWithKeys(fn ($id) => [$id => ['created_at' => now()]])->all());

            for ($i = random_int(0, 3); $i > 0; $i--) {
                $page->comments()->create(['user_id' => $users->random()->id, 'body' => fake()->randomElement(self::PAGE_COMMENTS)]);
            }

            $this->createPages($space, $children, $page, $users, $admin);
        }
    }

    private function seedIssues(Collection $users, User $admin): void
    {
        $statuses = collect([
            ['name' => 'To Do', 'appearance' => Appearance::Default],
            ['name' => 'In Progress', 'appearance' => Appearance::Primary],
            ['name' => 'In Review', 'appearance' => Appearance::Help],
            ['name' => 'Done', 'appearance' => Appearance::Success, 'is_done' => true],
            ['name' => "Won't Do", 'appearance' => Appearance::Subtle, 'is_done' => true],
        ])->map(fn (array $s, int $i) => IssueStatus::create($s + ['position' => ($i + 1) * 10]));

        $priorities = collect([
            ['name' => 'Highest', 'rank' => 50, 'icon' => 'angle-double-up', 'color' => '#DE350B'],
            ['name' => 'High', 'rank' => 40, 'icon' => 'arrow-up', 'color' => '#FF5630'],
            ['name' => 'Medium', 'rank' => 30, 'icon' => 'equals', 'color' => '#FFAB00'],
            ['name' => 'Low', 'rank' => 20, 'icon' => 'arrow-down', 'color' => '#2684FF'],
            ['name' => 'Lowest', 'rank' => 10, 'icon' => 'angle-double-down', 'color' => '#4C9AFF'],
        ])->map(fn (array $p) => IssuePriority::create($p));

        $projects = [
            Project::create(['key' => 'PF', 'name' => 'Pathfinder', 'appearance' => Appearance::Primary, 'lead_id' => $admin->id, 'description' => 'Route-planning service for delivery robots.']),
            Project::create(['key' => 'HDP', 'name' => 'Helpdesk Portal', 'appearance' => Appearance::Warning, 'lead_id' => $users->random()->id, 'description' => 'Customer self-service and ticketing.']),
        ];

        foreach ($projects as $index => $project) {
            foreach (self::ISSUES[$index] as [$title, $description, $labels]) {
                $created = now()->subDays(random_int(6, 40));
                $issue = Issue::createNumbered([
                    'project_id' => $project->id,
                    'title' => $title,
                    'description' => $description,
                    'status_id' => $statuses->random()->id,
                    'priority_id' => $priorities->random()->id,
                    'assignee_id' => random_int(0, 4) ? $users->random()->id : null,
                    'reporter_id' => $users->random()->id,
                    'labels' => $labels,
                    'due_date' => random_int(0, 1) ? now()->addDays(random_int(-5, 30))->toDateString() : null,
                    'estimate' => fake()->randomElement([null, 1, 2, 3, 5, 8]),
                ]);
                // Timestamps are not fillable: back-date them explicitly so the sample looks lived-in.
                $issue->forceFill(['created_at' => $created, 'updated_at' => $created->copy()->addDays(random_int(0, 5))->addHours(random_int(0, 23))])->save();

                $issue->watchers()->attach($users->random(random_int(1, 4))->pluck('id')->all());

                foreach (range(1, random_int(1, 3)) as $i) {
                    $issue->comments()->create(['user_id' => $users->random()->id, 'body' => fake()->randomElement(self::ISSUE_COMMENTS)]);
                }
            }
        }
    }

    private const DESCRIPTOR = <<<'MD'
A service descriptor is a YAML file that tells the platform how to build, deploy and identify a service.

```yaml
name: my-service-name
description: Resizes and caches product images.
organisation: platform-team
links:
  binary:
    name: registry.example.com/team/my-service-name
    type: docker
    tag: "${ARTIFACT_VERSION}"
```

This service descriptor can then be invoked in your build plan like so:

```bash
$ ARTIFACT_VERSION='0.0.1' svc deploy my-service-name -f my-service-name.sd.yml
```

Note that putting variables inside strings is **not supported**, so something like this will not work:

```yaml
links:
  binary:
    name: registry.example.com/team/my-service-name
    type: docker
    tag: foobar-"${ARTIFACT_VERSION}"
```

The field value must contain only the variable and nothing else.
MD;

    private const ENVIRONMENTS = <<<'MD'
Settings can be overridden per environment. Values in `environmentOverrides` replace the top-level ones.

```yaml
environmentOverrides:
  staging:
    scaling:
      min: 1
      max: 2
  production:
    scaling:
      min: 3
      max: 12
```

- Overrides are merged **key by key**.
- Unknown environments are ignored with a warning.
MD;

    private const PAGE_COMMENTS = [
        'Thanks, this saved me a lot of time!',
        'Could we add an example for the staging environment?',
        'Updated the registry URL in our team template accordingly.',
        'Is the variable syntax the same for the build plan?',
        'Great write-up. Linking this from the onboarding page.',
    ];

    private const ISSUE_COMMENTS = [
        'I can reproduce this on the latest build.',
        'Picking this up after stand-up.',
        'PR is up for review.',
        'Moved to the next sprint, blocked by the API change.',
        'Verified on staging, looks good.',
        'Do we have logs from the failing run?',
    ];

    /** [title, description, labels] per project. */
    private const ISSUES = [
        [
            ['Upgrade the map tile cache to the new storage engine', "Things to consider:\n\n1. The old engine is deprecated in the next release.\n2. Migrate existing tiles before switching.\n\nTest the upgrade on staging before rolling it out.", ['infra', 'upgrade']],
            ['Robots take the long way around closed corridors', "When a corridor is closed the planner falls back to the full graph.\n\n**Expected**: reroute using the nearest open corridor.", ['routing', 'bug']],
            ['Add battery level to the route cost function', 'Routes should avoid long detours when the battery is below 20%.', ['routing']],
            ['Expose planned routes over the public API', "Partners want to show ETAs.\n\n```http\nGET /v2/routes/{id}\n```", ['api']],
            ['Flaky test: planner handles concurrent requests', 'Fails about one run in ten on CI.', ['tests', 'bug']],
            ['Document the routing configuration', 'Write a page in Reference Docs describing every option.', ['docs']],
            ['Reduce cold-start time of the planner service', 'Currently 14 s; target is under 5 s.', ['performance']],
            ['Support multi-stop deliveries', 'A robot should accept up to five stops per trip.', ['routing', 'feature']],
        ],
        [
            ['Customers cannot attach screenshots larger than 2 MB', 'Raise the limit to 10 MB and show a clear error above it.', ['bug', 'uploads']],
            ['Add satisfaction survey after a ticket is closed', 'One question, five-point scale, optional comment.', ['feature']],
            ['Translate the portal into Japanese and Korean', 'Use the existing i18n files; product copy is ready.', ['i18n']],
            ['Search ignores accented characters', 'Searching "resume" does not find "résumé".', ['search', 'bug']],
            ['Agents need keyboard shortcuts for canned replies', "Proposal:\n\n- `Ctrl+1` … `Ctrl+9` insert reply 1–9", ['agents']],
            ['Weekly report of first-response time', 'E-mail the team lead every Monday.', ['reporting']],
        ],
    ];
}
