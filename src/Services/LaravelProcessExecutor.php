<?php

namespace DanielLopes\TemplateSync\Services;

use DanielLopes\TemplateSync\Contracts\ProcessExecutor;
use Illuminate\Contracts\Process\ProcessResult;
use Illuminate\Support\Facades\Process;

class LaravelProcessExecutor implements ProcessExecutor
{
    public function __construct(private readonly string $cwd) {}

    public function run(string|array $command): ProcessResult
    {
        return Process::path($this->cwd)->run($command);
    }
}
