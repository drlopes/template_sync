<?php

use DanielLopes\TemplateSync\Contracts\GitOperations;
use DanielLopes\TemplateSync\DTOs\MergeResult;
use DanielLopes\TemplateSync\Tests\Fakes\FakeGitOperations;
use Illuminate\Console\Command;

beforeEach(function () {
    $this->git = new FakeGitOperations;
    $this->app->bind(GitOperations::class, fn () => $this->git);
});

it('fails when template url is not configured', function () {
    config(['template-sync.url' => null]);

    $this->artisan('template:update')
        ->assertExitCode(Command::FAILURE)
        ->expectsOutputToContain('No template URL configured');
});

it('fails when there are uncommitted changes', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);
    $this->git->withUncommittedChanges();

    $this->artisan('template:update')
        ->assertExitCode(Command::FAILURE)
        ->expectsOutputToContain('Uncommitted changes detected');
});

it('exits with success and sync complete message after a clean sync', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);

    $this->artisan('template:update')
        ->assertExitCode(Command::SUCCESS)
        ->expectsOutputToContain('Template sync complete');
});

it('exits with success and already up to date message', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);
    $this->git->withMergeResult(new MergeResult(true, true));

    $this->artisan('template:update')
        ->assertExitCode(Command::SUCCESS)
        ->expectsOutputToContain('Already up to date');
});

it('exits with failure and conflict message on merge conflict', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);
    $this->git->withMergeResult(new MergeResult(false, false, ['src/Foo.php']));

    $this->artisan('template:update')
        ->assertExitCode(Command::FAILURE)
        ->expectsOutputToContain('Merge failed due to conflicts');
});

it('lists conflicted files in output', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);
    $this->git->withMergeResult(new MergeResult(false, false, ['src/Foo.php', 'src/Bar.php']));

    $this->artisan('template:update')
        ->expectsOutputToContain('src/Foo.php')
        ->expectsOutputToContain('src/Bar.php');
});
