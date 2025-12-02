<?php

namespace Fadyreda99\DateHelper;

use Illuminate\Support\ServiceProvider;

class DateHelperServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton('datehelper', function () {
            return new DateHelper();
        });
    }

    public function boot()
    {
        //
    }
}
