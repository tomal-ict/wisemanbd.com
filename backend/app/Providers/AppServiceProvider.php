<?php

namespace App\Providers;

use App\Models\Blog;
use App\Models\Brand;
use App\Models\Category;
use App\Models\LandingPage;
use App\Models\Page;
use App\Models\Product;
use App\Services\SeoAutomationService;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);
        Paginator::useBootstrap();

        $seoModels = [
            'product'  => Product::class,
            'category' => Category::class,
            'brand'    => Brand::class,
            'blog'     => Blog::class,
            'page'     => Page::class,
        ];

        foreach ($seoModels as $type => $modelClass) {
            $modelClass::saving(function ($model) use ($type) {
                if (app()->runningInConsole() && !app()->runningUnitTests()) {
                    return;
                }
                try {
                    if (get_setting('seo_auto_on_save', 1) == 1) {
                        app(SeoAutomationService::class)->fillModelSeo($model, $type, false);
                    }
                } catch (\Throwable $e) {
                    // Fail safely if settings table is not migrated yet
                }
            });

            $modelClass::saved(function () {
                Cache::forget(SeoAutomationService::SITEMAP_CACHE_KEY);
            });

            $modelClass::deleted(function () {
                Cache::forget(SeoAutomationService::SITEMAP_CACHE_KEY);
            });
        }

        LandingPage::saved(function () {
            Cache::forget(SeoAutomationService::SITEMAP_CACHE_KEY);
        });
        LandingPage::deleted(function () {
            Cache::forget(SeoAutomationService::SITEMAP_CACHE_KEY);
        });
    }

    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }
}
