<?php

use DanielLopes\TemplateSync\Services\ConfigFileWriter;

it('generates config with the correct remote name, url, and branch', function () {
    $config = makeTemplateConfig();
    $content = (new ConfigFileWriter)->generate($config);

    expect($content)
        ->toContain("'remote_name' => 'template'")
        ->toContain("'url' => 'https://github.com/owner/template'")
        ->toContain("'branch' => 'main'");
});

it('generates allow_unrelated_histories as false by default', function () {
    $content = (new ConfigFileWriter)->generate(makeTemplateConfig());

    expect($content)->toContain("'allow_unrelated_histories' => false");
});

it('generates allow_unrelated_histories as true when enabled', function () {
    $content = (new ConfigFileWriter)->generate(makeTemplateConfig(['allowUnrelatedHistories' => true]));

    expect($content)->toContain("'allow_unrelated_histories' => true");
});

it('generates delete_on_success as true by default', function () {
    $content = (new ConfigFileWriter)->generate(makeTemplateConfig());

    expect($content)->toContain("'delete_on_success' => true");
});

it('generates delete_on_success as false when disabled', function () {
    $content = (new ConfigFileWriter)->generate(makeTemplateConfig(['deleteOnSuccess' => false]));

    expect($content)->toContain("'delete_on_success' => false");
});

it('generates excluded paths', function () {
    $content = (new ConfigFileWriter)->generate(
        makeTemplateConfig(['excludedPaths' => ['README.md', '.env.example']])
    );

    expect($content)
        ->toContain("'README.md'")
        ->toContain("'.env.example'");
});

it('generates empty excluded paths when none given', function () {
    $content = (new ConfigFileWriter)->generate(makeTemplateConfig(['excludedPaths' => []]));

    expect($content)->toContain("'excluded_paths' => []");
});

it('escapes single quotes in the url', function () {
    $content = (new ConfigFileWriter)->generate(
        makeTemplateConfig(['url' => "https://github.com/o'wner/template"])
    );

    expect($content)->toContain("'https://github.com/o\\'wner/template'");
});

it('generates syntactically valid php', function () {
    $content = (new ConfigFileWriter)->generate(makeTemplateConfig());
    $tmpFile = tempnam(sys_get_temp_dir(), 'template-sync-test-').'.php';

    file_put_contents($tmpFile, $content);
    $result = shell_exec("php -l {$tmpFile} 2>&1");
    unlink($tmpFile);

    expect($result)->toContain('No syntax errors detected');
});
