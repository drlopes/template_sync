<?php

use DanielLopes\TemplateSync\DTOs\BackupBranchConfig;
use DanielLopes\TemplateSync\DTOs\TemplateConfig;

function makeTemplateConfig(array $overrides = []): TemplateConfig
{
    return new TemplateConfig(
        url: $overrides['url'] ?? 'https://github.com/owner/template',
        remoteName: $overrides['remoteName'] ?? 'template',
        branch: $overrides['branch'] ?? 'main',
        allowUnrelatedHistories: $overrides['allowUnrelatedHistories'] ?? false,
        excludedPaths: $overrides['excludedPaths'] ?? [],
        backup: new BackupBranchConfig(
            enabled: $overrides['backupEnabled'] ?? true,
            prefix: $overrides['backupPrefix'] ?? 'backup/before-template-update',
            deleteOnSuccess: $overrides['deleteOnSuccess'] ?? true,
        ),
    );
}

it('is configured when url is set', function () {
    expect(makeTemplateConfig()->isConfigured())->toBeTrue();
});

it('is not configured when url is empty', function () {
    expect(makeTemplateConfig(['url' => ''])->isConfigured())->toBeFalse();
});

it('reads all values from app config', function () {
    config([
        'template-sync.url' => 'https://github.com/owner/template',
        'template-sync.remote_name' => 'upstream',
        'template-sync.branch' => 'develop',
        'template-sync.allow_unrelated_histories' => true,
        'template-sync.excluded_paths' => ['README.md'],
        'template-sync.backup_branch.enabled' => false,
        'template-sync.backup_branch.prefix' => 'my-backup',
        'template-sync.backup_branch.delete_on_success' => false,
    ]);

    $config = TemplateConfig::fromAppConfig();

    expect($config->url)->toBe('https://github.com/owner/template')
        ->and($config->remoteName)->toBe('upstream')
        ->and($config->branch)->toBe('develop')
        ->and($config->allowUnrelatedHistories)->toBeTrue()
        ->and($config->excludedPaths)->toBe(['README.md'])
        ->and($config->backup->enabled)->toBeFalse()
        ->and($config->backup->prefix)->toBe('my-backup')
        ->and($config->backup->deleteOnSuccess)->toBeFalse();
});

it('uses sensible defaults from app config', function () {
    config(['template-sync.url' => null]);

    $config = TemplateConfig::fromAppConfig();

    expect($config->remoteName)->toBe('template')
        ->and($config->branch)->toBe('main')
        ->and($config->allowUnrelatedHistories)->toBeFalse()
        ->and($config->excludedPaths)->toBe([])
        ->and($config->backup->enabled)->toBeTrue()
        ->and($config->backup->prefix)->toBe('backup/before-template-update')
        ->and($config->backup->deleteOnSuccess)->toBeTrue();
});
