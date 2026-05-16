<?php

namespace DanielLopes\TemplateSync\Tests\Fakes;

use DanielLopes\TemplateSync\Services\ConfigFileWriter;

class FakeConfigFileWriter extends ConfigFileWriter
{
    public ?string $writtenContent = null;

    public function write(string $content): void
    {
        $this->writtenContent = $content;
    }
}
