<?php

namespace App\Providers;

use Illuminate\Support\Facades\Request;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        if(config('app.env') === 'production' || config('app.env') === 'staging') {
            \URL::forceScheme('https');
        }
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        if(config('app.env') === 'production' || config('app.env') === 'staging') {
            \URL::forceScheme('https');
            $this->app['request']->server->set('HTTPS','on');

            $currentUrl = Request()->getHttpHost();
            if(str_contains($currentUrl, 'admin')) {
                config(['app.portal_type' => 'admin']);
            }   
            if(str_contains($currentUrl, 'app')) {
                config(['app.portal_type' => 'user']);
            }   
            if(str_contains($currentUrl, 'api')) {
                config(['app.portal_type' => 'api']);
            }   

        }     
    }
} 
