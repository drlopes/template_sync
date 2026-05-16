<?php

use DanielLopes\TemplateSync\DTOs\BackupBranchConfig;

it('generates branch name from prefix and date', function () {
    $config = new BackupBranchConfig(
        enabled: true,
        prefix: 'backup/before-template-update',
        deleteOnSuccess: true,
    );

    expect($config->branchName(new DateTime('2025-05-16')))
        ->toBe('backup/before-template-update-2025-05-16');
});

it('uses current date when no date is provided', function () {
    $config = new BackupBranchConfig(
        enabled: true,
        prefix: 'backup/test',
        deleteOnSuccess: true,
    );

    expect($config->branchName())->toBe('backup/test-'.now()->format('Y-m-d'));
});
