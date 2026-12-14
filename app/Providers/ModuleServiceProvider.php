<?php

namespace App\Providers;

use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class ModuleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        $modulesPath = app_path('Modules');

        if (! is_dir($modulesPath)) {
            return;
        }

        foreach (glob($modulesPath.'/*') as $modulePath) {
            if (! is_dir($modulePath)) {
                continue;
            }

            $routesPath = $modulePath.'/routes';
            if (is_dir($routesPath)) {
                foreach (glob($routesPath.'/*.php') as $routeFile) {
                    Route::middleware('web')->group($routeFile);
                }
            }

            $viewsPath = $modulePath.'/Views';
            if (is_dir($viewsPath)) {
                $moduleName = strtolower(basename($modulePath));
                $this->loadViewsFrom($viewsPath, $moduleName);
            }
        }
    }
}
