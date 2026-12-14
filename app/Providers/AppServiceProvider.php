<?php

namespace App\Providers;

use App\Support\FrontendContext;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Resources return the entity itself; paginated collections still carry data/meta/links.
        JsonResource::withoutWrapping();

        Password::defaults(fn () => Password::min(8));

        // window.App for every page (see resources/views/partials/app-context.blade.php).
        View::composer('partials.app-context', function ($view) {
            $view->with('context', app(FrontendContext::class)->toArray());
        });
    }
}
