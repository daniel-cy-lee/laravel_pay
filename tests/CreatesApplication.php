<?php

namespace Tests;

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // Safety net: RefreshDatabase wipes the database, so never run against a real one.
        // Real environment variables (e.g. from Docker) take precedence over phpunit.xml's <env>.
        $connection = $app['config']->get('database.default');
        $database = $app['config']->get("database.connections.{$connection}.database");
        if ($database !== ':memory:') {
            throw new \RuntimeException("Refusing to run tests against [{$connection}:{$database}]; expected in-memory SQLite. Unset DB_* environment variables.");
        }

        return $app;
    }
}
