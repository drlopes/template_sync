<?php

namespace DanielLopes\TemplateSync\Contracts;

use Illuminate\Contracts\Process\ProcessResult;

interface ProcessExecutor
{
    public function run(string|array $command): ProcessResult;
}
