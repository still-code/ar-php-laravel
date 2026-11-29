<?php

namespace StillCode\ArPhpLaravel\Tests;

use Orchestra\Testbench\TestCase;
use PHPUnit\Framework\Attributes\Test;
use StillCode\ArPhpLaravel\ArPhpLaravelServiceProvider;

class ExampleTest extends TestCase
{
    protected function getPackageProviders($app): array
    {
        return [ArPhpLaravelServiceProvider::class];
    }

    #[Test]
    public function true_is_true(): void
    {
        $this->assertTrue(true);
    }
}
