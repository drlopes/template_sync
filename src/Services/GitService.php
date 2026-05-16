<?php

namespace DanielLopes\TemplateSync\Services;

use DanielLopes\TemplateSync\Contracts\GitOperations;
use DanielLopes\TemplateSync\Contracts\ProcessExecutor;
use DanielLopes\TemplateSync\DTOs\MergeResult;

class GitService implements GitOperations
{
    public function __construct(private readonly ProcessExecutor $executor) {}

    public function hasUncommittedChanges(): bool
    {
        $result = $this->executor->run('git status --porcelain');

        return ! empty(trim($result->output()));
    }

    public function remoteExists(string $name): bool
    {
        $result = $this->executor->run('git remote');
        $remotes = array_filter(explode("\n", trim($result->output())));

        return in_array($name, $remotes, true);
    }

    public function addRemote(string $name, string $url): void
    {
        $this->executor->run(['git', 'remote', 'add', $name, $url]);
    }

    public function fetch(string $remote): void
    {
        $this->executor->run(['git', 'fetch', $remote]);
    }

    public function createBranch(string $name): void
    {
        $this->executor->run(['git', 'branch', $name]);
    }

    public function deleteBranch(string $name): void
    {
        $this->executor->run(['git', 'branch', '-D', $name]);
    }

    public function merge(string $ref, bool $allowUnrelatedHistories = false): MergeResult
    {
        $command = array_values(array_filter([
            'git', 'merge', '--no-commit', '--no-ff',
            $allowUnrelatedHistories ? '--allow-unrelated-histories' : null,
            $ref,
        ]));

        $result = $this->executor->run($command);

        $output = $result->output().$result->errorOutput();
        $alreadyUpToDate = str_contains($output, 'Already up to date');

        if ($result->failed()) {
            return new MergeResult(false, false, $this->getConflictedFiles());
        }

        return new MergeResult(true, $alreadyUpToDate, []);
    }

    public function abortMerge(): void
    {
        $this->executor->run('git merge --abort');
    }

    public function getConflictedFiles(): array
    {
        $result = $this->executor->run('git diff --name-only --diff-filter=U');

        return array_values(array_filter(explode("\n", trim($result->output()))));
    }

    public function hasStagedChanges(): bool
    {
        $result = $this->executor->run('git diff --cached --quiet');

        return $result->exitCode() === 1;
    }

    public function restoreFiles(array $paths): void
    {
        foreach ($paths as $path) {
            $this->executor->run(['git', 'checkout', 'HEAD', '--', $path]);
        }
    }

    public function commit(string $message): void
    {
        $this->executor->run(['git', 'commit', '-m', $message]);
    }

    public function isInMergeState(): bool
    {
        return file_exists($this->gitDir().'/MERGE_HEAD');
    }

    public function writeSyncState(string $contents): void
    {
        file_put_contents($this->syncStateFile(), $contents);
    }

    public function readSyncState(): ?string
    {
        $file = $this->syncStateFile();

        if (! file_exists($file)) {
            return null;
        }

        return file_get_contents($file) ?: null;
    }

    public function clearSyncState(): void
    {
        $file = $this->syncStateFile();

        if (file_exists($file)) {
            unlink($file);
        }
    }

    private function gitDir(): string
    {
        return trim($this->executor->run('git rev-parse --git-dir')->output());
    }

    private function syncStateFile(): string
    {
        return $this->gitDir().'/TEMPLATE_SYNC_STATE';
    }
}
