<?php

namespace Tests\Feature;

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
        $user = User::factory()->create();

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
            $url = route($name, $name === 'users.show' ? ['user' => $user] : []);
            $this->actingAs($user)->get($url)->assertOk();
        }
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
