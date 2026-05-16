<?php

namespace DanielLopes\TemplateSync\DTOs;

class TemplateConfig
{
    public function __construct(
        public readonly string $url,
        public readonly string $remoteName,
        public readonly string $branch,
        public readonly bool $allowUnrelatedHistories,
        public readonly array $excludedPaths,
        public readonly BackupBranchConfig $backup,
    ) {}

    public function isConfigured(): bool
    {
        return ! empty($this->url);
    }

    public static function fromAppConfig(): self
    {
        return new self(
            url: (string) (config('template-sync.url') ?? ''),
            remoteName: config('template-sync.remote_name', 'template'),
            branch: config('template-sync.branch', 'main'),
            allowUnrelatedHistories: (bool) config('template-sync.allow_unrelated_histories', false),
            excludedPaths: (array) config('template-sync.excluded_paths', []),
            backup: new BackupBranchConfig(
                enabled: (bool) config('template-sync.backup_branch.enabled', true),
                prefix: config('template-sync.backup_branch.prefix', 'backup/before-template-update'),
                deleteOnSuccess: (bool) config('template-sync.backup_branch.delete_on_success', true),
            ),
        );
    }
}
