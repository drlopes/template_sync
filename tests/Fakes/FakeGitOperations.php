<?php

namespace DanielLopes\TemplateSync\Tests\Fakes;

use DanielLopes\TemplateSync\Contracts\GitOperations;
use DanielLopes\TemplateSync\DTOs\MergeResult;

class FakeGitOperations implements GitOperations
{
    public array $calls = [];

    private bool $uncommittedChanges = false;

    private array $existingRemotes = [];

    private MergeResult $mergeResult;

    private bool $inMergeState = false;

    private ?string $syncState = null;

    private array $conflictedFiles = [];

    public function __construct()
    {
        $this->mergeResult = new MergeResult(true, false);
    }

    public function withUncommittedChanges(): static
    {
        $this->uncommittedChanges = true;

        return $this;
    }

    public function withInMergeState(?string $syncState = ''): static
    {
        $this->inMergeState = true;
        $this->syncState = $syncState;

        return $this;
    }

    public function withConflictedFiles(array $files): static
    {
        $this->conflictedFiles = $files;

        return $this;
    }

    public function withExistingRemote(string $name): static
    {
        $this->existingRemotes[] = $name;

        return $this;
    }

    public function withMergeResult(MergeResult $result): static
    {
        $this->mergeResult = $result;

        return $this;
    }

    public function called(string $prefix): bool
    {
        foreach ($this->calls as $call) {
            if (str_starts_with($call, $prefix)) {
                return true;
            }
        }

        return false;
    }

    public function hasUncommittedChanges(): bool
    {
        $this->calls[] = 'hasUncommittedChanges';

        return $this->uncommittedChanges;
    }

    public function remoteExists(string $name): bool
    {
        $this->calls[] = "remoteExists:{$name}";

        return in_array($name, $this->existingRemotes, true);
    }

    public function addRemote(string $name, string $url): void
    {
        $this->calls[] = "addRemote:{$name}:{$url}";
    }

    public function fetch(string $remote): void
    {
        $this->calls[] = "fetch:{$remote}";
    }

    public function createBranch(string $name): void
    {
        $this->calls[] = "createBranch:{$name}";
    }

    public function deleteBranch(string $name): void
    {
        $this->calls[] = "deleteBranch:{$name}";
    }

    public function merge(string $ref, bool $allowUnrelatedHistories = false): MergeResult
    {
        $this->calls[] = "merge:{$ref}";

        return $this->mergeResult;
    }

    public function abortMerge(): void
    {
        $this->calls[] = 'abortMerge';
        $this->inMergeState = false;
        $this->conflictedFiles = [];
    }

    public function getConflictedFiles(): array
    {
        $this->calls[] = 'getConflictedFiles';

        return $this->conflictedFiles;
    }

    public function hasStagedChanges(): bool
    {
        $this->calls[] = 'hasStagedChanges';

        return false;
    }

    public function restoreFiles(array $paths): void
    {
        $this->calls[] = 'restoreFiles:'.implode(',', $paths);
    }

    public function commit(string $message): void
    {
        $this->calls[] = "commit:{$message}";
    }

    public function isInMergeState(): bool
    {
        $this->calls[] = 'isInMergeState';

        return $this->inMergeState;
    }

    public function writeSyncState(string $contents): void
    {
        $this->calls[] = "writeSyncState:{$contents}";
        $this->syncState = $contents;
        $this->inMergeState = true;
    }

    public function readSyncState(): ?string
    {
        $this->calls[] = 'readSyncState';

        return $this->syncState;
    }

    public function clearSyncState(): void
    {
        $this->calls[] = 'clearSyncState';
        $this->syncState = null;
    }
}
