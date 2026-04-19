<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        return [
            ...parent::share($request),
            'name' => config('app.name'),
            'auth' => [
                'user' => $request->user(),
            ],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'locale' => app()->getLocale(),
            'translations' => $this->translations(),
            'flash' => [
                'created_client_id' => fn () => $request->session()->get('created_client_id'),
                'status' => fn () => $request->session()->get('status'),
            ],
        ];
    }

    /**
     * Load the current locale's JSON translations, merged over the fallback locale.
     *
     * @return array<string, string>
     */
    private function translations(): array
    {
        $fallback = $this->loadJson(config('app.fallback_locale'));
        $current = $this->loadJson(app()->getLocale());

        return [...$fallback, ...$current];
    }

    /**
     * @return array<string, string>
     */
    private function loadJson(string $locale): array
    {
        $path = lang_path("{$locale}.json");

        if (! File::exists($path)) {
            return [];
        }

        return json_decode(File::get($path), true) ?? [];
    }
}
