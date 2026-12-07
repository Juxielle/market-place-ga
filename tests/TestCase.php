<?php

namespace Tests;

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    public function createApplication(): Application
    {
        $app = parent::createApplication();
        $config = $app->make('config');

        if (! $app->environment('testing')
            || $config->get('database.default') !== 'mysql'
            || $config->get('database.connections.mysql.database') !== 'marketplace_ga_test'
            || $config->get('database.connections.mysql.url')) {
            throw new RuntimeException('Les tests exigent un environnement testing et une base MySQL isolée nommée marketplace_ga_test.');
        }

        return $app;
    }
}
