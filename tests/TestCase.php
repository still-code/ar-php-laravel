<?php

namespace StillCode\ArPhpLaravel\Tests;

use Orchestra\Testbench\TestCase as Orchestra;
use StillCode\ArPhpLaravel\ArPhpLaravelServiceProvider;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [ArPhpLaravelServiceProvider::class];
    }
}
