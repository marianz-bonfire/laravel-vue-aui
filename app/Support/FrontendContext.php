<?php

namespace App\Support;

use App\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Illuminate\Routing\Router;

/**
 * Everything the Vue app needs from the server at boot, rendered once into window.App:
 * app identity, the signed-in user, named routes and resolved navigation.
 * The front end reads these instead of hardcoding names, URLs or menus.
 */
class FrontendContext
{
    public function __construct(private Router $router, private Request $request) {}

    public function toArray(): array
    {
        $user = $this->request->user();

        return [
            'name' => config('app.name'),
            'version' => config('app.version'),
            'user' => $user ? UserResource::make($user)->resolve() : null,
            'routes' => $this->routes(guest: $user === null),
            'navigation' => $user ? $this->navigation() : null,
            // Seeded demo credentials, published to guests only when APP_DEMO=true.
            'demo' => ! $user && config('app.demo.enabled')
                ? ['username' => config('app.demo.username'), 'password' => config('app.demo.password')]
                : null,
        ];
    }

    /**
     * Named routes as name => URI template, e.g. "api.users.update" => "api/users/{user}".
     *
     * @return array<string, string>
     */
    private function routes(bool $guest): array
    {
        return collect($this->router->getRoutes()->getRoutesByName())
            ->reject(fn (Route $route, string $name) => str_starts_with($name, 'generated::') || str_starts_with($name, 'storage.'))
            // Guests only need the login endpoint; do not publish the app's route map to them.
            ->filter(fn (Route $route, string $name) => ! $guest || $name === 'login')
            ->map(fn (Route $route) => $route->uri())
            ->all();
    }

    private function navigation(): array
    {
        $current = $this->request->route()?->getName();

        $map = function (array $item) use (&$map, $current): array {
            $routes = array_filter([$item['route'] ?? null, ...($item['children'] ?? [])]);

            return array_filter([
                'label' => isset($item['label']) ? __($item['label']) : null,
                'title' => isset($item['title']) ? __($item['title']) : null,
                'icon' => $item['icon'] ?? null,
                // Relative, so it can be compared with location.pathname (sidebar highlighting).
                'url' => isset($item['route']) ? route($item['route'], absolute: false) : null,
                'active' => in_array($current, $routes, true) || $this->containsActive($item, $current),
                'items' => isset($item['items']) ? array_map($map, $item['items']) : null,
                'groups' => isset($item['groups']) ? array_map($map, $item['groups']) : null,
                'records' => $item['records'] ?? null,
            ], fn ($value) => $value !== null);
        };

        return collect(['main', 'bottom', 'settings', 'admin'])
            ->mapWithKeys(fn (string $menu) => [$menu => array_map($map, config("navigation.{$menu}", []))])
            ->all();
    }

    private function containsActive(array $item, ?string $current): bool
    {
        foreach ([...($item['items'] ?? []), ...($item['groups'] ?? [])] as $child) {
            $routes = [$child['route'] ?? null, ...($child['children'] ?? [])];
            if (in_array($current, $routes, true) || $this->containsActive($child, $current)) {
                return true;
            }
        }

        return false;
    }
}
