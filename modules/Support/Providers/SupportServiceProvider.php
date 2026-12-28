<?php

namespace Modules\Support\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Routing\Router;

class SupportServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->register(\Modules\User\Providers\UserServiceProvider::class);

        $this->app->register(\Modules\Catalogue\Providers\CatalogueServiceProvider::class);

        $this->app->register(\Modules\CRM\Providers\CrmServiceProvider::class);

        $this->app->register(\Modules\Project\Providers\ProjectServiceProvider::class);

        $this->app->register(\Modules\Sale\Providers\SaleServiceProvider::class);
        $this->app->register(\Modules\Finance\Providers\FinanceServiceProvider::class);
        // $this->app->register(\Modules\Payment\Providers\PaymentServiceProvider::class);

        $this->app->register(\Modules\System\Providers\SystemServiceProvider::class);
        
    }

    public function boot(Router $router): void
    {
        //
    }
}
