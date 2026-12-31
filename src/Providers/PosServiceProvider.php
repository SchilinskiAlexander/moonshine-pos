<?php

declare(strict_types=1);

namespace SchilinskiAlexander\MoonShinePos\Providers;

use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use MoonShine\Contracts\Core\DependencyInjection\CoreContract;
use MoonShine\Laravel\DependencyInjection\MoonShineConfigurator;
use SchilinskiAlexander\MoonShineAnalytics\Contracts\DashboardWidget;
use SchilinskiAlexander\MoonShinePos\Http\Controllers\AssetController;
use SchilinskiAlexander\MoonShinePos\MoonShine\Resources\SaleResource;
use SchilinskiAlexander\MoonShinePos\MoonShine\Widgets\TodaySalesWidget;

final class PosServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../../config/moonshine-pos.php', 'moonshine-pos');

        // Baustein für die Übersicht, nur wenn moonshine-analytics installiert ist.
        if (interface_exists(DashboardWidget::class)) {
            $this->app->tag([TodaySalesWidget::class], 'moonshine-analytics.dashboard');
        }
    }

    /**
     * @param  CoreContract<MoonShineConfigurator>  $core
     */
    public function boot(CoreContract $core): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../../database/migrations');
        $this->loadTranslationsFrom(__DIR__.'/../../lang', 'moonshine-pos');
        $this->loadViewsFrom(__DIR__.'/../../resources/views', 'moonshine-pos');
        $this->loadRoutesFrom(__DIR__.'/../../routes/web.php');

        View::composer('moonshine-pos::pos.*', static function (\Illuminate\View\View $view): void {
            $view->with('assetVersion', AssetController::version());
        });

        if ($this->app->runningInConsole()) {
            $this->publishes([
                __DIR__.'/../../config/moonshine-pos.php' => config_path('moonshine-pos.php'),
            ], 'moonshine-pos-config');

            $this->publishes([
                __DIR__.'/../../lang' => $this->app->langPath('vendor/moonshine-pos'),
            ], 'moonshine-pos-lang');

            $this->publishes([
                __DIR__.'/../../resources/views' => resource_path('views/vendor/moonshine-pos'),
            ], 'moonshine-pos-views');
        }

        $core->resources([
            SaleResource::class,
        ]);
    }
}
