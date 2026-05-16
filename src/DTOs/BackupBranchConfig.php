<?php

namespace DanielLopes\TemplateSync\DTOs;

use DateTimeInterface;

class BackupBranchConfig
{
    public function __construct(
        public readonly bool $enabled,
        public readonly string $prefix,
        public readonly bool $deleteOnSuccess,
    ) {}

    public function branchName(?DateTimeInterface $date = null): string
    {
        $date ??= now();

        return $this->prefix.'-'.$date->format('Y-m-d');
    }
}
