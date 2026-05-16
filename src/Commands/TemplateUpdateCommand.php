<?php

namespace DanielLopes\TemplateSync\Commands;

use DanielLopes\TemplateSync\Contracts\GitOperations;
use DanielLopes\TemplateSync\DTOs\SyncStatus;
use DanielLopes\TemplateSync\DTOs\TemplateConfig;
use DanielLopes\TemplateSync\Services\TemplateSyncOperation;
use Illuminate\Console\Command;

class TemplateUpdateCommand extends Command
{
    public $signature = 'template:update';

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
        };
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
        $this->error('Merge failed due to conflicts. The merge has been aborted.');

        if (! empty($conflictedFiles)) {
            $this->newLine();
            $this->line('Conflicting files:');

            foreach ($conflictedFiles as $file) {
                $this->line("  <fg=red>✗</> {$file}");
            }
        }

        if ($backupBranch) {
            $this->newLine();
            $this->line("Backup branch <fg=yellow>{$backupBranch}</> preserved.");
            $this->line("Restore with: <fg=yellow>git checkout {$backupBranch}</>");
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
