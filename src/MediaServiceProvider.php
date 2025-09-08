<?php

namespace Platform\Media;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Livewire\Livewire;
use Platform\Core\PlatformCore;
use Platform\Core\Routing\ModuleRouter;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Platform\Media\Contracts\MediaServiceInterface;
use Platform\Media\Contracts\MediaUploadInterface;
use Platform\Media\Contracts\MediaVariantInterface;
use Platform\Media\Services\MediaService;
use Platform\Media\Services\MediaUploadService;
use Platform\Media\Services\MediaVariantService;
use Platform\Media\Livewire\Dashboard;
use Platform\Media\Livewire\Sidebar;
use Platform\Media\Livewire\Pool\Index as PoolIndex;
use Platform\Media\Livewire\Pool\Show as PoolShow;
use Platform\Media\Livewire\Upload\Index as UploadIndex;
use Platform\Media\Livewire\Files\Show as FilesShow;

class MediaServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     */
    public function register(): void
    {
        // Config laden
        $this->mergeConfigFrom(__DIR__ . '/../config/media.php', 'media');

        // Service Bindings
        $this->app->bind(MediaUploadInterface::class, MediaUploadService::class);
        $this->app->bind(MediaVariantInterface::class, MediaVariantService::class);
        $this->app->bind(MediaServiceInterface::class, MediaService::class);

        // Singleton für Hauptservice
        $this->app->singleton(MediaService::class, function ($app) {
            return new MediaService(
                $app->make(MediaUploadInterface::class),
                $app->make(MediaVariantInterface::class)
            );
        });
    }

    /**
     * Bootstrap services.
     */
    public function boot(): void
    {
        // Schritt 1: Config laden
        $this->mergeConfigFrom(__DIR__.'/../config/media.php', 'media');
        
        // Schritt 2: Existenzprüfung (config jetzt verfügbar)
        if (
            config()->has('media.routing') &&
            config()->has('media.navigation') &&
            Schema::hasTable('modules')
        ) {
            PlatformCore::registerModule([
                'key'        => 'media',
                'title'      => 'Media',
                'routing'    => config('media.routing'),
                'guard'      => config('media.guard'),
                'navigation' => config('media.navigation'),
                'sidebar'    => config('media.sidebar'),
            ]);
        }

        // Schritt 3: Wenn Modul registriert, Routes laden
        if (PlatformCore::getModule('media')) {
            ModuleRouter::group('media', function () {
                $this->loadRoutesFrom(__DIR__.'/../routes/guest.php');
            }, requireAuth: false);

            ModuleRouter::group('media', function () {
                $this->loadRoutesFrom(__DIR__.'/../routes/web.php');
            });
        }

        // Schritt 4: Migrationen laden
        $this->loadMigrationsFrom(__DIR__ . '/../database/migrations');

        // Schritt 5: Config veröffentlichen
        $this->publishes([
            __DIR__.'/../config/media.php' => config_path('media.php'),
        ], 'media-config');

        // Schritt 6: Views & Livewire
        $this->loadViewsFrom(__DIR__ . '/../resources/views', 'media');

        // Livewire Components registrieren
        Livewire::component('media.dashboard', Dashboard::class);
        Livewire::component('media.sidebar', Sidebar::class);
        Livewire::component('media.pool.index', PoolIndex::class);
        // PoolShow wurde entfernt - alle Details zeigen auf FilesShow
        Livewire::component('media.upload.index', UploadIndex::class);
        Livewire::component('media.files.show', FilesShow::class);

        // Navigation registrieren
        $this->registerNavigation();
    }

    /**
     * Navigation registrieren
     */
    protected function registerNavigation(): void
    {
        // Navigation wird über die Config gesteuert
        // Siehe: config/media.php -> navigation
    }


}
