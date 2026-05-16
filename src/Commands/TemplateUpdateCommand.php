<?php

namespace DanielLopes\TemplateSync\Commands;

use DanielLopes\TemplateSync\Contracts\GitOperations;
use DanielLopes\TemplateSync\DTOs\SyncStatus;
use DanielLopes\TemplateSync\DTOs\TemplateConfig;
use DanielLopes\TemplateSync\Services\TemplateSyncOperation;
use Illuminate\Console\Command;

class TemplateUpdateCommand extends Command
{
    public $signature = 'template:update {--continue : Finish a sync after resolving conflicts manually} {--abort : Abort a sync that is paused on conflicts}';

    public $description = 'Fetch and merge the latest changes from the template repository.';

    public function handle(GitOperations $git, TemplateSyncOperation $operation): int
    {
        $config = TemplateConfig::fromAppConfig();

        $this->newLine();
        $this->line('<fg=green;options=bold>Template Sync — Update</>');
        $this->newLine();

        if (! $config->isConfigured()) {
            $this->error('No template URL configured.');
            $this->line('Run <fg=yellow>php artisan template:connect</> first, or set url in config/template-sync.php.');

            return self::FAILURE;
        }

        if ($this->option('abort')) {
            return $this->handleAbort($git, $operation);
        }

        if ($this->option('continue')) {
            return $this->handleContinue($git, $operation, $config);
        }

        if ($git->isInMergeState()) {
            $this->error('A template sync is already in progress.');
            $this->line('Resolve the conflicts and run <fg=yellow>php artisan template:update --continue</>,');
            $this->line('or run <fg=yellow>php artisan template:update --abort</> to cancel.');

            return self::FAILURE;
        }

        if ($git->hasUncommittedChanges()) {
            $this->error('Uncommitted changes detected.');
            $this->line('Please commit or stash your changes before running template:update.');

            return self::FAILURE;
        }

        $result = $operation->execute($config, $this->line(...));

        return match ($result->status) {
            SyncStatus::AlreadyUpToDate => $this->renderAlreadyUpToDate(),
            SyncStatus::Conflict => $this->renderConflict($result->conflictedFiles, $result->preservedBackupBranch),
            SyncStatus::Success => $this->renderSuccess($result->preservedBackupBranch),
            SyncStatus::Aborted => self::SUCCESS,
        };
    }

    private function handleAbort(GitOperations $git, TemplateSyncOperation $operation): int
    {
        if (! $git->isInMergeState()) {
            $this->error('No template sync is in progress — nothing to abort.');

            return self::FAILURE;
        }

        $result = $operation->abort();

        $this->info('Merge aborted. Working tree restored.');

        if ($result->preservedBackupBranch) {
            $this->line("Backup branch <fg=yellow>{$result->preservedBackupBranch}</> preserved.");
        }

        return self::SUCCESS;
    }

    private function handleContinue(GitOperations $git, TemplateSyncOperation $operation, TemplateConfig $config): int
    {
        if (! $git->isInMergeState()) {
            $this->error('No template sync is in progress — nothing to continue.');

            return self::FAILURE;
        }

        $remainingConflicts = $git->getConflictedFiles();

        if (! empty($remainingConflicts)) {
            $this->error('There are still unresolved conflicts:');

            foreach ($remainingConflicts as $file) {
                $this->line("  <fg=red>✗</> {$file}");
            }

            $this->newLine();
            $this->line('Resolve them, stage with <fg=yellow>git add</>, then re-run <fg=yellow>php artisan template:update --continue</>.');

            return self::FAILURE;
        }

        $result = $operation->continueMerge($config, $this->line(...));

        return $this->renderSuccess($result->preservedBackupBranch);
    }

    private function renderAlreadyUpToDate(): int
    {
        $this->newLine();
        $this->info('Already up to date. Nothing to sync.');

        return self::SUCCESS;
    }

    private function renderConflict(array $conflictedFiles, ?string $backupBranch): int
    {
        $this->newLine();
        $this->error('Merge paused due to conflicts.');

        if (! empty($conflictedFiles)) {
            $this->newLine();
            $this->line('Conflicting files:');

            foreach ($conflictedFiles as $file) {
                $this->line("  <fg=red>✗</> {$file}");
            }
        }

        $this->newLine();
        $this->line('Resolve the conflicts, stage your fixes with <fg=yellow>git add</>, then:');
        $this->line('  • Run <fg=yellow>php artisan template:update --continue</> to finish the sync.');
        $this->line('  • Run <fg=yellow>php artisan template:update --abort</> to cancel and restore.');

        if ($backupBranch) {
            $this->newLine();
            $this->line("Backup branch <fg=yellow>{$backupBranch}</> available if you need to bail out: <fg=yellow>git checkout {$backupBranch}</>");
        }

        return self::FAILURE;
    }

    private function renderSuccess(?string $backupBranch): int
    {
        $this->newLine();
        $this->info('Template sync complete!');

        if ($backupBranch) {
            $this->line("Backup branch <fg=yellow>{$backupBranch}</> preserved.");
        }

        return self::SUCCESS;
    }
}
