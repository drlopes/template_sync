<?php

use DanielLopes\TemplateSync\DTOs\MergeResult;
use DanielLopes\TemplateSync\DTOs\SyncStatus;
use DanielLopes\TemplateSync\Services\TemplateSyncOperation;
use DanielLopes\TemplateSync\Tests\Fakes\FakeGitOperations;

beforeEach(function () {
    $this->git = new FakeGitOperations;
    $this->operation = new TemplateSyncOperation($this->git);
});

// --- Remote setup ---

it('adds the remote when it does not exist', function () {
    $this->operation->execute(makeTemplateConfig());

    expect($this->git->calls)->toContain('addRemote:template:https://github.com/owner/template');
});

it('skips adding the remote when it already exists', function () {
    $this->git->withExistingRemote('template');

    $this->operation->execute(makeTemplateConfig());

    expect($this->git->called('addRemote'))->toBeFalse();
});

// --- Backup branch ---

it('creates a backup branch before fetching', function () {
    $this->operation->execute(makeTemplateConfig());

    $createPos = array_search(
        collect($this->git->calls)->first(fn ($c) => str_starts_with($c, 'createBranch')),
        $this->git->calls
    );
    $fetchPos = array_search('fetch:template', $this->git->calls);

    expect($createPos)->toBeLessThan($fetchPos);
});

it('skips the backup branch when backup is disabled', function () {
    $this->operation->execute(makeTemplateConfig(['backupEnabled' => false]));

    expect($this->git->called('createBranch'))->toBeFalse();
});

it('deletes the backup branch after a successful sync when delete_on_success is true', function () {
    $result = $this->operation->execute(makeTemplateConfig(['deleteOnSuccess' => true]));

    expect($this->git->called('deleteBranch'))->toBeTrue()
        ->and($result->preservedBackupBranch)->toBeNull();
});

it('preserves the backup branch after a successful sync when delete_on_success is false', function () {
    $result = $this->operation->execute(makeTemplateConfig(['deleteOnSuccess' => false]));

    expect($result->preservedBackupBranch)->not->toBeNull();
});

it('deletes the backup branch when already up to date', function () {
    $this->git->withMergeResult(new MergeResult(true, true));

    $this->operation->execute(makeTemplateConfig());

    expect($this->git->called('deleteBranch'))->toBeTrue();
});

it('preserves the backup branch on conflict', function () {
    $this->git->withMergeResult(new MergeResult(false, false, ['src/Foo.php']));

    $result = $this->operation->execute(makeTemplateConfig());

    expect($result->preservedBackupBranch)->not->toBeNull();
});

// --- Fetch and merge ---

it('fetches from the configured remote', function () {
    $this->operation->execute(makeTemplateConfig(['remoteName' => 'upstream']));

    expect($this->git->calls)->toContain('fetch:upstream');
});

it('merges the correct ref', function () {
    $this->operation->execute(makeTemplateConfig(['remoteName' => 'template', 'branch' => 'main']));

    expect($this->git->calls)->toContain('merge:template/main');
});

// --- Success ---

it('returns success status on a clean merge', function () {
    $result = $this->operation->execute(makeTemplateConfig());

    expect($result->status)->toBe(SyncStatus::Success);
});

it('restores excluded paths before committing on success', function () {
    $this->operation->execute(makeTemplateConfig(['excludedPaths' => ['README.md', '.env.example']]));

    $restorePos = array_search('restoreFiles:README.md,.env.example', $this->git->calls);
    $commitPos = array_search(
        collect($this->git->calls)->first(fn ($c) => str_starts_with($c, 'commit')),
        $this->git->calls
    );

    expect($restorePos)->not->toBeFalse()
        ->and($restorePos)->toBeLessThan($commitPos);
});

it('skips restoring files when no excluded paths are configured', function () {
    $this->operation->execute(makeTemplateConfig(['excludedPaths' => []]));

    expect($this->git->called('restoreFiles'))->toBeFalse();
});

it('commits after a successful merge', function () {
    $this->operation->execute(makeTemplateConfig());

    expect($this->git->called('commit'))->toBeTrue();
});

// --- Already up to date ---

it('returns already up to date status', function () {
    $this->git->withMergeResult(new MergeResult(true, true));

    $result = $this->operation->execute(makeTemplateConfig());

    expect($result->status)->toBe(SyncStatus::AlreadyUpToDate);
});

it('does not commit when already up to date', function () {
    $this->git->withMergeResult(new MergeResult(true, true));

    $this->operation->execute(makeTemplateConfig());

    expect($this->git->called('commit'))->toBeFalse();
});

// --- Conflict ---

it('returns conflict status on a failed merge', function () {
    $this->git->withMergeResult(new MergeResult(false, false, ['src/Foo.php', 'src/Bar.php']));

    $result = $this->operation->execute(makeTemplateConfig());

    expect($result->status)->toBe(SyncStatus::Conflict)
        ->and($result->conflictedFiles)->toBe(['src/Foo.php', 'src/Bar.php']);
});

it('leaves the merge in progress on conflict so the user can resolve it', function () {
    $this->git->withMergeResult(new MergeResult(false, false, []));

    $this->operation->execute(makeTemplateConfig());

    expect($this->git->called('abortMerge'))->toBeFalse();
});

it('writes sync state with the backup branch name on conflict', function () {
    $this->git->withMergeResult(new MergeResult(false, false, []));

    $this->operation->execute(makeTemplateConfig());

    expect($this->git->called('writeSyncState'))->toBeTrue();
});

it('does not commit on conflict', function () {
    $this->git->withMergeResult(new MergeResult(false, false, []));

    $this->operation->execute(makeTemplateConfig());

    expect($this->git->called('commit'))->toBeFalse();
});

// --- Continue ---

it('continues a paused merge by committing and clearing sync state', function () {
    $this->git->withInMergeState('backup/before-template-update-2026-05-16');

    $result = $this->operation->continueMerge(makeTemplateConfig(['deleteOnSuccess' => false]));

    expect($result->status)->toBe(SyncStatus::Success)
        ->and($this->git->called('commit'))->toBeTrue()
        ->and($this->git->called('clearSyncState'))->toBeTrue();
});

it('restores excluded paths before committing when continuing', function () {
    $this->git->withInMergeState('backup/before-template-update-2026-05-16');

    $this->operation->continueMerge(makeTemplateConfig(['excludedPaths' => ['README.md']]));

    $restorePos = array_search('restoreFiles:README.md', $this->git->calls);
    $commitPos = array_search(
        collect($this->git->calls)->first(fn ($c) => str_starts_with($c, 'commit')),
        $this->git->calls
    );

    expect($restorePos)->not->toBeFalse()
        ->and($restorePos)->toBeLessThan($commitPos);
});

it('deletes the backup branch on continue when delete_on_success is true', function () {
    $this->git->withInMergeState('backup/before-template-update-2026-05-16');

    $result = $this->operation->continueMerge(makeTemplateConfig(['deleteOnSuccess' => true]));

    expect($this->git->called('deleteBranch'))->toBeTrue()
        ->and($result->preservedBackupBranch)->toBeNull();
});

it('handles continue when no backup branch was preserved', function () {
    $this->git->withInMergeState('');

    $result = $this->operation->continueMerge(makeTemplateConfig(['backupEnabled' => false]));

    expect($result->status)->toBe(SyncStatus::Success)
        ->and($this->git->called('deleteBranch'))->toBeFalse();
});

// --- Abort ---

it('aborts a paused merge and clears sync state', function () {
    $this->git->withInMergeState('backup/before-template-update-2026-05-16');

    $result = $this->operation->abort();

    expect($result->status)->toBe(SyncStatus::Aborted)
        ->and($this->git->called('abortMerge'))->toBeTrue()
        ->and($this->git->called('clearSyncState'))->toBeTrue();
});

it('preserves the backup branch on abort', function () {
    $this->git->withInMergeState('backup/before-template-update-2026-05-16');

    $result = $this->operation->abort();

    expect($result->preservedBackupBranch)->toBe('backup/before-template-update-2026-05-16')
        ->and($this->git->called('deleteBranch'))->toBeFalse();
});
