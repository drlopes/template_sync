<?php

namespace DanielLopes\TemplateSync\Services;

use Closure;
use DanielLopes\TemplateSync\Contracts\GitOperations;
use DanielLopes\TemplateSync\DTOs\SyncResult;
use DanielLopes\TemplateSync\DTOs\TemplateConfig;

class TemplateSyncOperation
{
    public function __construct(private readonly GitOperations $git) {}

    public function execute(TemplateConfig $config, ?Closure $progress = null): SyncResult
    {
        $emit = $progress ?? static fn (string $msg) => null;

        if (! $this->git->remoteExists($config->remoteName)) {
            $emit("  Adding remote <fg=yellow>{$config->remoteName}</>...");
            $this->git->addRemote($config->remoteName, $config->url);
        }

        $backupBranchName = null;

        if ($config->backup->enabled) {
            $backupBranchName = $config->backup->branchName();
            $emit("  Creating backup branch <fg=yellow>{$backupBranchName}</>...");
            $this->git->createBranch($backupBranchName);
        }

        $emit("  Fetching from <fg=yellow>{$config->remoteName}</>...");
        $this->git->fetch($config->remoteName);

        $ref = "{$config->remoteName}/{$config->branch}";
        $emit("  Merging <fg=yellow>{$ref}</>...");
        $mergeResult = $this->git->merge($ref, $config->allowUnrelatedHistories);

        if ($mergeResult->isAlreadyUpToDate()) {
            if ($backupBranchName) {
                $this->git->deleteBranch($backupBranchName);
            }

            return SyncResult::alreadyUpToDate();
        }

        if (! $mergeResult->isSuccessful()) {
            $this->git->writeSyncState((string) $backupBranchName);

            return SyncResult::conflict($mergeResult->getConflictedFiles(), $backupBranchName);
        }

        return $this->finalize($config, $backupBranchName, $emit);
    }

    public function continueMerge(TemplateConfig $config, ?Closure $progress = null): SyncResult
    {
        $emit = $progress ?? static fn (string $msg) => null;

        $backupBranchName = $this->git->readSyncState();
        $backupBranchName = $backupBranchName === '' ? null : $backupBranchName;

        return $this->finalize($config, $backupBranchName, $emit);
    }

    public function abort(): SyncResult
    {
        $backupBranchName = $this->git->readSyncState();
        $backupBranchName = $backupBranchName === '' || $backupBranchName === null ? null : $backupBranchName;

        $this->git->abortMerge();
        $this->git->clearSyncState();

        return SyncResult::aborted($backupBranchName);
    }

    private function finalize(TemplateConfig $config, ?string $backupBranchName, Closure $emit): SyncResult
    {
        if (! empty($config->excludedPaths)) {
            $emit('  Restoring excluded paths to local versions...');
            $this->git->restoreFiles($config->excludedPaths);
        }

        $ref = "{$config->remoteName}/{$config->branch}";
        $emit('  Committing merged changes...');
        $this->git->commit("chore: sync changes from template ({$ref})");

        $this->git->clearSyncState();

        if ($backupBranchName && $config->backup->deleteOnSuccess) {
            $this->git->deleteBranch($backupBranchName);
            $backupBranchName = null;
        }

        return SyncResult::success($backupBranchName);
    }
}
