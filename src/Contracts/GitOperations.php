<?php

namespace DanielLopes\TemplateSync\Contracts;

use DanielLopes\TemplateSync\DTOs\MergeResult;

interface GitOperations
{
    public function hasUncommittedChanges(): bool;

    public function remoteExists(string $name): bool;

    public function addRemote(string $name, string $url): void;

    public function fetch(string $remote): void;

    public function createBranch(string $name): void;

    public function deleteBranch(string $name): void;

    public function merge(string $ref, bool $allowUnrelatedHistories = false): MergeResult;

    public function abortMerge(): void;

    public function getConflictedFiles(): array;

    public function hasStagedChanges(): bool;

    public function restoreFiles(array $paths): void;

    public function commit(string $message): void;

    public function isInMergeState(): bool;

    public function writeSyncState(string $contents): void;

    public function readSyncState(): ?string;

    public function clearSyncState(): void;
}
