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
        ->expectsOutputToContain('Merge paused due to conflicts');
});

it('lists conflicted files in output', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);
    $this->git->withMergeResult(new MergeResult(false, false, ['src/Foo.php', 'src/Bar.php']));

    $this->artisan('template:update')
        ->expectsOutputToContain('src/Foo.php')
        ->expectsOutputToContain('src/Bar.php');
});

it('mentions --continue and --abort on conflict', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);
    $this->git->withMergeResult(new MergeResult(false, false, ['src/Foo.php']));

    $this->artisan('template:update')
        ->expectsOutputToContain('--continue')
        ->expectsOutputToContain('--abort');
});

it('does not abort the merge on conflict — leaves it for the user to resolve', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);
    $this->git->withMergeResult(new MergeResult(false, false, ['src/Foo.php']));

    $this->artisan('template:update');

    expect($this->git->called('abortMerge'))->toBeFalse();
});

// --- In-progress detection ---

it('blocks a fresh sync when a merge is already in progress', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);
    $this->git->withInMergeState('backup/before-template-update-2026-05-16');

    $this->artisan('template:update')
        ->assertExitCode(Command::FAILURE)
        ->expectsOutputToContain('A template sync is already in progress');
});

// --- --abort ---

it('aborts a paused merge when --abort is passed', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);
    $this->git->withInMergeState('backup/before-template-update-2026-05-16');

    $this->artisan('template:update', ['--abort' => true])
        ->assertExitCode(Command::SUCCESS)
        ->expectsOutputToContain('Merge aborted');

    expect($this->git->called('abortMerge'))->toBeTrue();
});

it('fails --abort when no merge is in progress', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);

    $this->artisan('template:update', ['--abort' => true])
        ->assertExitCode(Command::FAILURE)
        ->expectsOutputToContain('No template sync is in progress');
});

// --- --continue ---

it('continues a paused merge when --continue is passed and all conflicts are resolved', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);
    $this->git->withInMergeState('backup/before-template-update-2026-05-16');

    $this->artisan('template:update', ['--continue' => true])
        ->assertExitCode(Command::SUCCESS)
        ->expectsOutputToContain('Template sync complete');
});

it('fails --continue when conflicts are still unresolved', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);
    $this->git
        ->withInMergeState('backup/before-template-update-2026-05-16')
        ->withConflictedFiles(['src/Foo.php']);

    $this->artisan('template:update', ['--continue' => true])
        ->assertExitCode(Command::FAILURE)
        ->expectsOutputToContain('unresolved conflicts')
        ->expectsOutputToContain('src/Foo.php');
});

it('fails --continue when no merge is in progress', function () {
    config(['template-sync.url' => 'https://github.com/owner/template']);

    $this->artisan('template:update', ['--continue' => true])
        ->assertExitCode(Command::FAILURE)
        ->expectsOutputToContain('No template sync is in progress');
});
