<?php

namespace DanielLopes\TemplateSync\DTOs;

class SyncResult
{
    public function __construct(
        public readonly SyncStatus $status,
        public readonly array $conflictedFiles = [],
        public readonly ?string $preservedBackupBranch = null,
    ) {}

    public static function success(?string $preservedBackupBranch = null): self
    {
        return new self(SyncStatus::Success, preservedBackupBranch: $preservedBackupBranch);
    }

    public static function alreadyUpToDate(): self
    {
        return new self(SyncStatus::AlreadyUpToDate);
    }

    public static function conflict(array $conflictedFiles, ?string $preservedBackupBranch = null): self
    {
        return new self(SyncStatus::Conflict, $conflictedFiles, $preservedBackupBranch);
    }

    public static function aborted(?string $preservedBackupBranch = null): self
    {
        return new self(SyncStatus::Aborted, preservedBackupBranch: $preservedBackupBranch);
    }
}
