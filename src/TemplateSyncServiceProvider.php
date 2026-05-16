<?php

namespace DanielLopes\TemplateSync;

use DanielLopes\TemplateSync\Commands\TemplateConnectCommand;
use DanielLopes\TemplateSync\Commands\TemplateUpdateCommand;
use DanielLopes\TemplateSync\Contracts\GitOperations;
use DanielLopes\TemplateSync\Services\GitService;
use DanielLopes\TemplateSync\Services\LaravelProcessExecutor;
use Spatie\LaravelPackageTools\Package;
use Spatie\LaravelPackageTools\PackageServiceProvider;

class TemplateSyncServiceProvider extends PackageServiceProvider
{
    public function configurePackage(Package $package): void
    {
        $package
            ->name('template-sync')
            ->hasConfigFile('template-sync')
            ->hasCommand(TemplateConnectCommand::class)
            ->hasCommand(TemplateUpdateCommand::class);
    }

    public function packageRegistered(): void
    {
        $this->app->singleton(GitOperations::class, fn () => new GitService(new LaravelProcessExecutor(base_path())));
    }
}
