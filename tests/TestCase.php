<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication;

    /**
     * Safety net: tests use RefreshDatabase, which drops every table.
     *
     * This runs right after the application boots and BEFORE traits such as
     * RefreshDatabase, so a wrong connection (for example a cached config
     * pointing at MySQL) stops the run before any table is touched.
     */
    protected function refreshApplication()
    {
        parent::refreshApplication();

        $default = $this->app['config']->get('database.default');
        $database = $this->app['config']->get("database.connections.{$default}.database");

        if ($default !== 'sqlite' || $database !== ':memory:') {
            throw new RuntimeException(
                "Tests must run on in-memory SQLite (see phpunit.xml). Refusing to run against \"{$default}:{$database}\". "
                . 'If you ran "php artisan config:cache" locally, run "php artisan config:clear".'
            );
        }
    }
}
