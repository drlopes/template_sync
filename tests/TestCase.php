<?php

namespace DanielLopes\TemplateSync\Tests;

use DanielLopes\TemplateSync\TemplateSyncServiceProvider;
use Orchestra\Testbench\TestCase as Orchestra;

class TestCase extends Orchestra
{
    protected function getPackageProviders($app): array
    {
        return [
            TemplateSyncServiceProvider::class,
        ];
    }
}
