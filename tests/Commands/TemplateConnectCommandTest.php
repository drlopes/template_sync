<?php

use DanielLopes\TemplateSync\Contracts\GitOperations;
use DanielLopes\TemplateSync\Services\ConfigFileWriter;
use DanielLopes\TemplateSync\Tests\Fakes\FakeConfigFileWriter;
use DanielLopes\TemplateSync\Tests\Fakes\FakeGitOperations;
use Illuminate\Console\Command;

beforeEach(function () {
    $this->git = new FakeGitOperations;
    $this->writer = new FakeConfigFileWriter;
    $this->app->bind(GitOperations::class, fn () => $this->git);
    $this->app->bind(ConfigFileWriter::class, fn () => $this->writer);
});

it('writes config and adds remote on the happy path', function () {
    $this->artisan('template:connect')
        ->expectsQuestion('Template repository URL (e.g. https://github.com/owner/my-template)', 'https://github.com/owner/template')
        ->expectsQuestion('Remote name', 'template')
        ->expectsQuestion('Default branch on the template', 'main')
        ->expectsConfirmation('Allow merging unrelated histories?', 'no')
        ->expectsConfirmation('Auto-delete backup branch after a successful sync?', 'yes')
        ->expectsQuestion('Paths to exclude from template syncs, comma-separated (optional)', '')
        ->expectsConfirmation('Write this configuration?', 'yes')
        ->assertExitCode(Command::SUCCESS);

    expect($this->writer->writtenContent)->not->toBeNull()
        ->and($this->git->called('addRemote'))->toBeTrue();
});

it('writes correct values into the config file', function () {
    $this->artisan('template:connect')
        ->expectsQuestion('Template repository URL (e.g. https://github.com/owner/my-template)', 'https://github.com/owner/template')
        ->expectsQuestion('Remote name', 'upstream')
        ->expectsQuestion('Default branch on the template', 'develop')
        ->expectsConfirmation('Allow merging unrelated histories?', 'yes')
        ->expectsConfirmation('Auto-delete backup branch after a successful sync?', 'no')
        ->expectsQuestion('Paths to exclude from template syncs, comma-separated (optional)', 'README.md, .env.example')
        ->expectsConfirmation('Write this configuration?', 'yes')
        ->assertExitCode(Command::SUCCESS);

    expect($this->writer->writtenContent)
        ->toContain("'url' => 'https://github.com/owner/template'")
        ->toContain("'remote_name' => 'upstream'")
        ->toContain("'branch' => 'develop'")
        ->toContain("'allow_unrelated_histories' => true")
        ->toContain("'delete_on_success' => false")
        ->toContain("'README.md'")
        ->toContain("'.env.example'");
});

it('skips writing config when user declines confirmation', function () {
    $this->artisan('template:connect')
        ->expectsQuestion('Template repository URL (e.g. https://github.com/owner/my-template)', 'https://github.com/owner/template')
        ->expectsQuestion('Remote name', 'template')
        ->expectsQuestion('Default branch on the template', 'main')
        ->expectsConfirmation('Allow merging unrelated histories?', 'no')
        ->expectsConfirmation('Auto-delete backup branch after a successful sync?', 'yes')
        ->expectsQuestion('Paths to exclude from template syncs, comma-separated (optional)', '')
        ->expectsConfirmation('Write this configuration?', 'no')
        ->assertExitCode(Command::SUCCESS);

    expect($this->writer->writtenContent)->toBeNull()
        ->and($this->git->called('addRemote'))->toBeFalse();
});

it('fails when template url is empty', function () {
    $this->artisan('template:connect')
        ->expectsQuestion('Template repository URL (e.g. https://github.com/owner/my-template)', '')
        ->assertExitCode(Command::FAILURE)
        ->expectsOutputToContain('Template URL is required');
});

it('skips adding remote when it already exists', function () {
    $this->git->withExistingRemote('template');

    $this->artisan('template:connect')
        ->expectsQuestion('Template repository URL (e.g. https://github.com/owner/my-template)', 'https://github.com/owner/template')
        ->expectsQuestion('Remote name', 'template')
        ->expectsQuestion('Default branch on the template', 'main')
        ->expectsConfirmation('Allow merging unrelated histories?', 'no')
        ->expectsConfirmation('Auto-delete backup branch after a successful sync?', 'yes')
        ->expectsQuestion('Paths to exclude from template syncs, comma-separated (optional)', '')
        ->expectsConfirmation('Write this configuration?', 'yes')
        ->assertExitCode(Command::SUCCESS)
        ->expectsOutputToContain('already exists');

    expect($this->git->called('addRemote'))->toBeFalse();
});

it('exits cleanly when already configured and user declines reconfigure', function () {
    config(['template-sync.url' => 'https://github.com/owner/existing-template']);

    $this->artisan('template:connect')
        ->expectsOutputToContain('Already connected to')
        ->expectsConfirmation('Reconfigure?', 'no')
        ->assertExitCode(Command::SUCCESS);

    expect($this->writer->writtenContent)->toBeNull();
});

it('allows reconfiguring when already connected and user confirms', function () {
    config(['template-sync.url' => 'https://github.com/owner/existing-template']);

    $this->artisan('template:connect')
        ->expectsConfirmation('Reconfigure?', 'yes')
        ->expectsQuestion('Template repository URL (e.g. https://github.com/owner/my-template)', 'https://github.com/owner/new-template')
        ->expectsQuestion('Remote name', 'template')
        ->expectsQuestion('Default branch on the template', 'main')
        ->expectsConfirmation('Allow merging unrelated histories?', 'no')
        ->expectsConfirmation('Auto-delete backup branch after a successful sync?', 'yes')
        ->expectsQuestion('Paths to exclude from template syncs, comma-separated (optional)', '')
        ->expectsConfirmation('Write this configuration?', 'yes')
        ->assertExitCode(Command::SUCCESS);

    expect($this->writer->writtenContent)->not->toBeNull();
});
