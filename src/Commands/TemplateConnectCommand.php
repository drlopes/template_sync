<?php

namespace DanielLopes\TemplateSync\Commands;

use DanielLopes\TemplateSync\Contracts\GitOperations;
use DanielLopes\TemplateSync\DTOs\BackupBranchConfig;
use DanielLopes\TemplateSync\DTOs\TemplateConfig;
use DanielLopes\TemplateSync\Services\ConfigFileWriter;
use Illuminate\Console\Command;

class TemplateConnectCommand extends Command
{
    public $signature = 'template:connect';

    public $description = 'Connect this repository to its template remote for future syncing.';

    public function handle(GitOperations $git, ConfigFileWriter $writer): int
    {
        $this->newLine();
        $this->line('<fg=green;options=bold>Template Sync — Connect</>');
        $this->newLine();

        $existingUrl = config('template-sync.url');

        if ($existingUrl) {
            $this->warn("Already connected to: {$existingUrl}");

            if (! $this->confirm('Reconfigure?', false)) {
                return self::SUCCESS;
            }

            $this->newLine();
        }

        $url = $this->ask('Template repository URL (e.g. https://github.com/owner/my-template)');

        if (empty($url)) {
            $this->error('Template URL is required.');

            return self::FAILURE;
        }

        $remoteName = $this->ask('Remote name', 'template');
        $branch = $this->ask('Default branch on the template', 'main');
        $allowUnrelated = $this->confirm('Allow merging unrelated histories?', false);
        $deleteBackupOnSuccess = $this->confirm('Auto-delete backup branch after a successful sync?', true);

        $excludedInput = $this->ask('Paths to exclude from template syncs, comma-separated (optional)');
        $excludedPaths = array_values(array_filter(
            array_map('trim', explode(',', $excludedInput ?? ''))
        ));

        $this->newLine();
        $this->table(
            ['Setting', 'Value'],
            [
                ['Template URL', $url],
                ['Remote name', $remoteName],
                ['Branch', $branch],
                ['Allow unrelated histories', $allowUnrelated ? 'yes' : 'no'],
                ['Delete backup on success', $deleteBackupOnSuccess ? 'yes' : 'no'],
                ['Excluded paths', empty($excludedPaths) ? '(none)' : implode(', ', $excludedPaths)],
            ]
        );

        if (! $this->confirm('Write this configuration?', true)) {
            $this->line('Aborted. Nothing was changed.');

            return self::SUCCESS;
        }

        $config = new TemplateConfig(
            url: $url,
            remoteName: $remoteName,
            branch: $branch,
            allowUnrelatedHistories: $allowUnrelated,
            excludedPaths: $excludedPaths,
            backup: new BackupBranchConfig(
                enabled: true,
                prefix: 'backup/before-template-update',
                deleteOnSuccess: $deleteBackupOnSuccess,
            ),
        );

        $writer->write($writer->generate($config));
        $this->info('Configuration saved to config/template-sync.php');

        if ($git->remoteExists($remoteName)) {
            $this->warn("Remote '{$remoteName}' already exists. Skipping git remote add.");
        } else {
            $git->addRemote($remoteName, $url);
            $this->info("Git remote '{$remoteName}' added.");
        }

        $this->newLine();
        $this->info('All done! Run <fg=yellow>php artisan template:update</> to pull in template changes.');

        return self::SUCCESS;
    }
}
