<?php

namespace DanielLopes\TemplateSync\Services;

use DanielLopes\TemplateSync\DTOs\TemplateConfig;

class ConfigFileWriter
{
    public function generate(TemplateConfig $config): string
    {
        $remoteName = $config->remoteName;
        $urlEscaped = str_replace("'", "\\'", $config->url);
        $branch = $config->branch;
        $allowUnrelatedStr = $config->allowUnrelatedHistories ? 'true' : 'false';
        $deleteOnSuccessStr = $config->backup->deleteOnSuccess ? 'true' : 'false';

        $excludedPathsStr = '';
        if (! empty($config->excludedPaths)) {
            $lines = array_map(fn ($p) => "\n        '".str_replace("'", "\\'", $p)."',", $config->excludedPaths);
            $excludedPathsStr = implode('', $lines)."\n    ";
        }

        return <<<PHP
        <?php

        return [

            'remote_name' => '{$remoteName}',

            'url' => '{$urlEscaped}',

            'branch' => '{$branch}',

            'merge_strategy' => 'merge',

            'allow_unrelated_histories' => {$allowUnrelatedStr},

            'backup_branch' => [
                'enabled' => true,
                'prefix' => 'backup/before-template-update',
                'delete_on_success' => {$deleteOnSuccessStr},
            ],

            'excluded_paths' => [{$excludedPathsStr}],

        ];
        PHP;
    }

    public function write(string $content): void
    {
        file_put_contents(config_path('template-sync.php'), $content);
    }
}
