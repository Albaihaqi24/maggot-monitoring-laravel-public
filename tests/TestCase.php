<?php

namespace Tests;

abstract class TestCase extends \Illuminate\Foundation\Testing\TestCase
{
    public function createApplication()
    {
        $app = parent::createApplication();
        if (! $app->environment('testing') || config('database.default') !== 'mysql' || config('database.connections.mysql.database') !== 'maggot_monitoring_test' || config('database.connections.mysql.username') !== 'maggot_test') {
            throw new \RuntimeException('Pengujian hanya boleh memakai MySQL maggot_monitoring_test dengan akun maggot_test.');
        }

        return $app;
    }

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
    }
}
