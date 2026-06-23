<?php

namespace App\Providers;

use App\Services\CartService;
use App\Models\WishlistItem;
use App\Services\Translation\Contracts\TranslationProvider;
use App\Services\Translation\Providers\GoogleTranslateProvider;
use App\Services\Translation\Providers\NullTranslationProvider;
use App\Services\Translation\Providers\MockTranslationProvider;
use App\Services\Translation\TranslationService;
use App\Support\SafeFilesystem;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(Filesystem::class, SafeFilesystem::class);
        $this->app->singleton(TranslationProvider::class, function ($app): TranslationProvider {
            $provider = strtolower((string) config('services.translation.provider', 'mock'));

            return match ($provider) {
                'google' => $app->make(GoogleTranslateProvider::class),
                'mock' => $app->make(MockTranslationProvider::class),
                default => $app->make(NullTranslationProvider::class),
            };
        });

        $this->app->singleton(TranslationService::class, function ($app): TranslationService {
            return new TranslationService($app->make(TranslationProvider::class));
        });
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::composer(['partials.navbar', 'partials.product-card', 'products.show', 'account.wishlist'], function ($view): void {
            static $wishlistPayload = null;
            static $cartCount = null;

            if ($wishlistPayload === null) {
                $wishlistPayload = [
                    'count' => 0,
                    'product_ids' => [],
                ];

                if (auth()->check()) {
                    $wishlistProductIds = WishlistItem::query()
                    ->where('user_id', auth()->id())
                    ->pluck('product_id')
                    ->map(fn ($id) => (int) $id)
                    ->unique()
                    ->values()
                    ->all();

                    $wishlistPayload = [
                        'count' => count($wishlistProductIds),
                        'product_ids' => $wishlistProductIds,
                    ];
                }
            }

            $cartCount ??= app(CartService::class)->count();

            $view->with('cartCount', $cartCount);
            $view->with('wishlistCount', $wishlistPayload['count']);
            $view->with('wishlistProductIds', $wishlistPayload['product_ids']);
        });
    }
}
