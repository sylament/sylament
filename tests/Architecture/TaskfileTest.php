<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use Sylament\Tests\Architecture\Documentation\DocumentationFiles;
use Sylament\Tests\Architecture\Taskfile\Taskfile;

/**
 * Convention test for Taskfile.yaml: every script of composer.json and of both package.json files is run by a task,
 * so `task --list` stays the whole list of what a contributor runs.
 */

it('reads the commands a task runs and skips its calls of other tasks', function (): void {
    $yaml = "version: '3'\ntasks:\n  check:\n    cmds:\n      - task: test\n      - pnpm test:types\n  test:\n    cmds:\n      - cmd: composer test\n";

    expect(Taskfile::commands($yaml))->toBe(['pnpm test:types', 'composer test']);
});

it('finds a script no task runs', function (): void {
    $commands = ['composer test:pest -- {{.CLI_ARGS}}', 'pnpm --dir apps/website build'];

    expect(Taskfile::uncalledScripts($commands, ['composer' => ['test', 'test:pest'], 'pnpm' => ['build'], 'pnpm --dir apps/website' => ['build']]))
        ->toBe(['composer test', 'pnpm build']);
});

it('runs every script of composer.json and of both package.json files from a task', function (): void {
    $root = DocumentationFiles::repositoryRoot();
    $uncalled = Taskfile::uncalledScripts(Taskfile::commands((string) file_get_contents($root . '/Taskfile.yaml')), [
        'composer' => DocumentationFiles::scripts('composer.json'),
        'pnpm' => DocumentationFiles::scripts('package.json'),
        'pnpm --dir apps/website' => DocumentationFiles::scripts('apps/website/package.json'),
    ]);

    // Only CI deploys the site, and only from the head of main once its gates pass.
    $missing = array_values(array_diff($uncalled, ['pnpm --dir apps/website deploy']));

    expect($missing)->toBe([], "Scripts no task in Taskfile.yaml runs:\n" . implode("\n", $missing));
});
