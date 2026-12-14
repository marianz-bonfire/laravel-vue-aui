<?php

namespace App\Providers;

use App\Models\Issue;
use App\Models\Page;
use App\Models\User;
use App\Support\FrontendContext;
use Illuminate\Database\Eloquent\Relations\Relation;
use Illuminate\Http\Resources\Json\JsonResource;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /** Morph alias => model. Commentable entities are the ones listed here besides "user". */
    public const MORPH_MAP = [
        'user' => User::class,
        'page' => Page::class,
        'issue' => Issue::class,
    ];

    /** Aliases that accept comments. */
    public const COMMENTABLE = ['page', 'issue'];

    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        // Resources return the entity itself; paginated collections still carry data/meta/links.
        JsonResource::withoutWrapping();

        Password::defaults(fn () => Password::min(8));

        // Stable aliases instead of class names in polymorphic columns (comments.commentable_type).
        // The keys are also the "commentable_type" values the comments API accepts.
        Relation::enforceMorphMap(self::MORPH_MAP);

        // window.App for every page (see resources/views/partials/app-context.blade.php).
        View::composer('partials.app-context', function ($view) {
            $view->with('context', app(FrontendContext::class)->toArray());
        });
    }
}
