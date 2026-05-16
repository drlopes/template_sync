<?php

namespace DanielLopes\TemplateSync\DTOs;

class MergeResult
{
    public function __construct(
        private readonly bool $successful,
        private readonly bool $alreadyUpToDate,
        private readonly array $conflictedFiles = [],
    ) {}

    public function isSuccessful(): bool
    {
        return $this->successful;
    }

    public function isAlreadyUpToDate(): bool
    {
        return $this->alreadyUpToDate;
    }

    public function getConflictedFiles(): array
    {
        return $this->conflictedFiles;
    }
}
