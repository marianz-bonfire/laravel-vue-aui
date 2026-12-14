<?php

namespace Tests\Feature;

use App\Models\Issue;
use App\Models\Page;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Routing\Route;
use Illuminate\Support\Facades\Route as Router;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }

    public function test_guests_are_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect(route('login'));
        $this->get(route('dashboard'))->assertRedirect(route('login'));
        $this->getJson(route('api.users.index'))->assertUnauthorized();
        $this->get(route('login'))->assertOk()->assertSee('window.App', false);
    }

    public function test_every_page_renders_for_a_signed_in_user(): void
    {
        $this->seed();
        $user = User::firstOrFail();
        $page = Page::whereNotNull('parent_id')->firstOrFail();
        $issue = Issue::firstOrFail();

        // Parameters for the pages that need a record.
        $parameters = [
            'users.show' => ['user' => $user],
            'spaces.show' => ['space' => $page->space],
            'pages.show' => ['space' => $page->space, 'page' => $page],
            'projects.show' => ['project' => $issue->project],
            'issues.show' => ['project' => $issue->project, 'number' => $issue->number],
        ];

        // Every named GET page (not the JSON API), so new pages are covered automatically.
        $pages = collect(Router::getRoutes()->getRoutesByName())
            ->filter(fn (Route $route, string $name) => in_array('GET', $route->methods(), true)
                && $name !== 'login'
                && ! str_starts_with($name, 'api.')
                && ! str_starts_with($name, 'storage.')
                && ! str_starts_with($name, 'generated::'))
            ->keys();

        $this->assertNotEmpty($pages);

        foreach ($pages as $name) {
            $response = $this->actingAs($user)->get(route($name, $parameters[$name] ?? []));
            // A space opens on its home page.
            $name === 'spaces.show' ? $response->assertRedirect() : $response->assertOk();
        }

        $this->actingAs($user)->get(route('pages.show', ['space' => $page->space, 'page' => $page]))
            ->assertSee($page->title)->assertSee('docs-page', false);
        $this->get(route('issues.show', ['project' => $issue->project, 'number' => 999]))->assertNotFound();
    }

    public function test_frontend_context_publishes_routes_and_navigation(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('dashboard'))
            ->assertSee('"api.users.update":"api\/users\/{user}"', false)
            ->assertSee('"navigation":', false)
            ->assertSee(md5(strtolower($user->email)), false); // avatar_url (JSON-escaped in the page)
    }

    public function test_demo_credentials_are_only_published_when_enabled(): void
    {
        config(['app.demo.enabled' => false]);
        $this->get(route('login'))->assertSee('"demo":null', false);

        config(['app.demo.enabled' => true]);
        $this->get(route('login'))->assertSee('"username":"'.config('app.demo.username').'"', false);
    }
}
