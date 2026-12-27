<?php

declare(strict_types=1);

namespace Webmonks\DocumentNumbers;

use Illuminate\Support\ServiceProvider;

class DocumentNumbersServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }
}
