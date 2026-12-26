<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;

trait CreatesApplication
{
    /**
     * Creates the application.
     *
     * @return \Illuminate\Foundation\Application
     */
    public function createApplication()
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        $connection = $app['config']->get('database.connections.'.$app['config']->get('database.default'));
        if (!$app->environment('testing') || $app->configurationIsCached()
            || ($connection['driver'] ?? null) !== 'mysql'
            || ($connection['database'] ?? null) !== 'debtors_book_testing'
            || ($connection['username'] ?? null) !== 'debtors_book_testing') {
            throw new \RuntimeException('Tests require the isolated debtors_book_testing database and user without cached configuration.');
        }

        return $app;
    }

}
