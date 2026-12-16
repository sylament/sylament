<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture\Taskfile;

use Symfony\Component\Yaml\Yaml;

/**
 * Taskfile.yaml, the go-task index of the scripts and one-liners a contributor runs, as data for TaskfileTest,
 * which keeps every manifest script in it. The rules are in .claude/rules/repository/taskfile.md and their reasoning in
 * docs/internals/monorepo.md.
 */
final class Taskfile
{
    /**
     * @return list<string> each command a task runs, in file order; a call of another task is not one
     */
    public static function commands(string $yaml): array
    {
        $parsed = Yaml::parse($yaml);
        $tasks = is_array($parsed) && is_array($parsed['tasks'] ?? null) ? $parsed['tasks'] : [];
        $commands = [];

        foreach ($tasks as $task) {
            foreach (is_array($task) && is_array($task['cmds'] ?? null) ? $task['cmds'] : [] as $command) {
                if (is_array($command)) {
                    $command = $command['cmd'] ?? null;
                }

                if (is_string($command)) {
                    $commands[] = $command;
                }
            }
        }

        return $commands;
    }

    /**
     * @param list<string>                     $commands
     * @param array<string, list<array-key>>   $scripts  script names by the command prefix that runs them, such as `pnpm --dir apps/website`
     *
     * @return list<string> each script no command starts with its prefix and name, written as that command
     */
    public static function uncalledScripts(array $commands, array $scripts): array
    {
        $uncalled = [];

        foreach ($scripts as $prefix => $names) {
            foreach ($names as $name) {
                $call = "{$prefix} {$name}";
                $pattern = '/^' . preg_quote($call, '/') . '(\s|$)/';

                if ([] === preg_grep($pattern, $commands)) {
                    $uncalled[] = $call;
                }
            }
        }

        return $uncalled;
    }
}
