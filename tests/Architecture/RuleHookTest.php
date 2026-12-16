<?php

declare(strict_types=1);

namespace Sylament\Tests\Architecture;

use LogicException;
use Sylament\Tests\Architecture\Instructions\InstructionFiles;
use Sylament\Tests\Architecture\Rules\RuleHook;
use Sylament\Tests\Architecture\Rules\RuleHookFixture;
use Sylament\Tests\Infrastructure\WorkerDirectory;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Yaml\Yaml;

/**
 * The rule hook loads a path-scoped rule when a Bash command touches a file the rule covers, which Claude Code
 * itself does only for the Read, Edit and Write tools and plain single-file views; the reasoning is in
 * docs/internals/agent-instructions.md.
 */

beforeEach(function (): void {
    $this->root = RuleHookFixture::project([
        '.claude/rules/php.md' => RuleHookFixture::rule(['packages/*/src/**/*.php'], "# PHP rules\n\n- php rule\n"),
        '.claude/rules/tests.md' => RuleHookFixture::rule(['packages/*/tests/**'], "# Test rules\n\n- tests rule\n"),
        '.claude/rules/trail.md' => RuleHookFixture::rule(['/docs/progress/**'], "# Trail rules\n\n- trail rule\n"),
        '.claude/rules/manifests.md' => RuleHookFixture::rule(['/composer.json', 'packages/*/composer.json'], "# Manifest rules\n\n- manifests rule\n"),
        'composer.json' => "{}\n",
        'packages/forms/composer.json' => "{}\n",
        'packages/forms/src/Components/TextInput.php' => "<?php\n",
        'packages/forms/tests/Unit/TextInputTest.php' => "<?php\n",
        'packages/forms/assets/src/styles/input.css' => "a {}\n",
        'docs/progress/forms/text-input.md' => "# Text input\n",
    ]);
    $this->hook = new RuleHook($this->root, $this->root . '-store');
});

afterEach(function (): void {
    new Filesystem()->remove($this->root);
    new Filesystem()->remove($this->root . '-store');
});

it('loads the rule of a file the command touches', function (string $command): void {
    $context = RuleHookFixture::context($this->hook, RuleHookFixture::bash(str_replace('{root}', $this->root, $command), $this->root));

    expect($context)->toContain('- php rule')->toContain('.claude/rules/php.md');
})->with([
    'a piped read' => ['cat packages/forms/src/Components/TextInput.php | head -5'],
    'a quoted path' => ['grep -n "make" "packages/forms/src/Components/TextInput.php" | head'],
    'a redirected read' => ['cat packages/forms/src/Components/TextInput.php 2>/dev/null'],
    'an absolute path' => ["sed -n '1,5p' {root}/packages/forms/src/Components/TextInput.php | cat"],
    'a script' => ["python3 -c \"print(open('packages/forms/src/Components/TextInput.php').read())\""],
    'an in-place write' => ["sed -i '' 's/a/b/' packages/forms/src/Components/TextInput.php"],
    'a new file' => ["cat > packages/forms/src/Components/Toggle.php <<'EOF'\n<?php\nEOF"],
    "a directory at the rule's fixed prefix" => ['grep -rn make packages/forms/src | head'],
    'a wildcard path' => ['grep -rn make packages/*/src | head'],
]);

it('loads every rule the command touches', function (): void {
    $context = RuleHookFixture::context($this->hook, RuleHookFixture::bash('grep -n make packages/forms/src/Components/TextInput.php docs/progress/forms/text-input.md', $this->root));

    expect($context)->toContain('- php rule')->toContain('- trail rule');
});

it('loads a rule kept in a folder under .claude/rules', function (): void {
    $root = RuleHookFixture::project([
        '.claude/rules/frontend/css.md' => RuleHookFixture::rule(['packages/*/assets/src/styles/**'], "# CSS rules\n\n- css rule\n"),
        'packages/forms/assets/src/styles/input.css' => "a {}\n",
    ]);
    $context = RuleHookFixture::context(new RuleHook($root, $root . '-store'), RuleHookFixture::bash('cat packages/forms/assets/src/styles/input.css | head', $root));
    new Filesystem()->remove([$root, $root . '-store']);

    expect($context)->toContain('- css rule')->toContain('.claude/rules/frontend/css.md');
});

it('resolves a relative path against the cd before it', function (): void {
    $context = RuleHookFixture::context($this->hook, RuleHookFixture::bash('cd ' . $this->root . '/packages/forms && grep -n make src/Components/TextInput.php | head', '/'));

    expect($context)->toContain('- php rule');
});

it('reads a dot as the directory it stands for', function (): void {
    $context = RuleHookFixture::context($this->hook, RuleHookFixture::bash('grep -rn make . | head', $this->root . '/packages/forms/src'));

    expect($context)->toContain('- php rule');
});

it('matches a root-anchored rule', function (): void {
    expect(RuleHookFixture::context($this->hook, RuleHookFixture::bash('cat docs/progress/forms/text-input.md | head', $this->root)))->toContain('- trail rule');
});

it('matches a file-shaped glob through its file', function (): void {
    expect(RuleHookFixture::context($this->hook, RuleHookFixture::bash('cat packages/forms/composer.json | head', $this->root)))->toContain('- manifests rule');
});

it("loads nothing for a command that touches no rule's files", function (string $command): void {
    expect(RuleHookFixture::context($this->hook, RuleHookFixture::bash($command, $this->root)))->toBeNull();
})->with([
    'a directory above every fixed prefix' => ['grep -rn make packages/forms | head'],
    "a directory holding none of the rule's files" => ['grep -rn color packages/forms/assets/src/styles'],
    'a path outside the project' => ['cat /elsewhere/packages/forms/src/Components/TextInput.php | head'],
    'a path that climbs out of the project' => ['cat ../lane/packages/forms/src/Components/TextInput.php | head'],
    'no path at all' => ['git status --short'],
]);

it('loads a rule once per agent', function (): void {
    $input = RuleHookFixture::bash('cat packages/forms/src/Components/TextInput.php | head', $this->root);
    RuleHookFixture::context($this->hook, $input);

    expect(RuleHookFixture::context($this->hook, $input))->toBeNull();
});

it('loads a rule again for a subagent', function (): void {
    RuleHookFixture::context($this->hook, RuleHookFixture::bash('cat packages/forms/src/Components/TextInput.php | head', $this->root));

    expect(RuleHookFixture::context($this->hook, RuleHookFixture::bash('cat packages/forms/src/Components/TextInput.php | head', $this->root, agent: 'a1')))->toContain('- php rule');
});

it('skips a rule Claude Code already loaded for the agent', function (): void {
    $this->hook->handle(RuleHookFixture::nativeLoad($this->root . '/.claude/rules/php.md'));

    expect(RuleHookFixture::context($this->hook, RuleHookFixture::bash('cat packages/forms/src/Components/TextInput.php | head', $this->root)))->toBeNull();
});

it('skips a rule the agent has printed whole with cat', function (string $command, array $printed): void {
    $output = mb_trim(implode('', array_map(fn(string $rule): string => (string) file_get_contents("{$this->root}/.claude/rules/{$rule}"), $printed)));
    RuleHookFixture::context($this->hook, RuleHookFixture::bash(str_replace('{root}', $this->root, $command), $this->root, response: ['stdout' => $output]));

    expect(RuleHookFixture::context($this->hook, RuleHookFixture::bash('cat packages/forms/tests/Unit/TextInputTest.php | head', $this->root)))->toBeNull();
})->with([
    'a plain cat' => ['cat .claude/rules/tests.md', ['tests.md']],
    'a cat after a cd' => ['cd {root}/.claude && cat rules/tests.md', ['tests.md']],
    'an absolute path' => ['cat {root}/.claude/rules/tests.md', ['tests.md']],
    'a cat of two rules' => ['cat .claude/rules/php.md .claude/rules/tests.md', ['php.md', 'tests.md']],
    'a cat silencing its errors' => ['cat .claude/rules/tests.md 2>/dev/null', ['tests.md']],
]);

it('skips a rule the same command prints whole before touching its files', function (): void {
    $output = file_get_contents($this->root . '/.claude/rules/tests.md') . '<?php';

    expect(RuleHookFixture::context($this->hook, RuleHookFixture::bash('cat .claude/rules/tests.md && cat packages/forms/tests/Unit/TextInputTest.php | head', $this->root, response: ['stdout' => $output])))->toBeNull();
});

it('loads a rule the agent has seen only part of', function (string $command, string $event, ?array $response): void {
    $rule = mb_trim((string) file_get_contents($this->root . '/.claude/rules/tests.md'));
    $response = null === $response ? null : array_map(static fn(mixed $value): mixed => '{rule}' === $value ? $rule : $value, $response);
    RuleHookFixture::context($this->hook, RuleHookFixture::bash($command, $this->root, event: $event, response: $response));

    expect(RuleHookFixture::context($this->hook, RuleHookFixture::bash('cat packages/forms/tests/Unit/TextInputTest.php | head', $this->root)))->toContain('- tests rule');
})->with([
    // A {rule} output holds the rule whole, so the command's shape alone must refuse it.
    'head' => ['head -5 .claude/rules/tests.md', 'PostToolUse', ['stdout' => '{rule}']],
    'grep' => ['grep -n rule .claude/rules/tests.md', 'PostToolUse', ['stdout' => '{rule}']],
    'sed -n' => ["sed -n '1,3p' .claude/rules/tests.md", 'PostToolUse', ['stdout' => '{rule}']],
    'a cat piped onward' => ['cat .claude/rules/tests.md | head -5', 'PostToolUse', ['stdout' => '{rule}']],
    'a cat fed from a pipe' => ['echo | cat .claude/rules/tests.md', 'PostToolUse', ['stdout' => '{rule}']],
    'a cat in a substitution' => ['rules=$(cat .claude/rules/tests.md)', 'PostToolUse', ['stdout' => '{rule}']],
    'a cat redirected away' => ['cat .claude/rules/tests.md > /dev/null', 'PostToolUse', ['stdout' => '{rule}']],
    'a cat continued into a pipe' => ["cat .claude/rules/tests.md \\\n  | head -5", 'PostToolUse', ['stdout' => '{rule}']],
    'a cat inside a heredoc body' => ["cat > notes.txt <<'EOF'\ncat .claude/rules/tests.md\nEOF", 'PostToolUse', ['stdout' => '{rule}']],
    'a failed cat' => ['cat .claude/rules/tests.md', 'PostToolUseFailure', ['stdout' => '{rule}']],
    'a cat whose output Claude Code cut to a preview' => ['cat .claude/rules/tests.md', 'PostToolUse', ['stdout' => '{rule}', 'persistedOutputPath' => '/Users/agent/.claude/projects/p/s/tool-results/b1', 'persistedOutputSize' => 34_501]],
    'a cat in a substitution among other commands' => ['x=$(echo a && cat .claude/rules/tests.md && echo b)', 'PostToolUse', ['stdout' => '']],
    'a cat in a group piped onward' => ['(echo; cat .claude/rules/tests.md; echo) | head -3', 'PostToolUse', ['stdout' => "\n---\npaths:"]],
    'a cat a failed command skips' => ['false && cat .claude/rules/tests.md; true', 'PostToolUse', ['stdout' => '']],
    'a numbered cat' => ['cat -n .claude/rules/tests.md', 'PostToolUse', ['stdout' => "     1\t---\n     2\tpaths:\n     3\t  - \"packages/*/tests/**\"\n     4\tdescription: A rule.\n     5\t---\n     6\t# Test rules\n     7\t\n     8\t- tests rule"]],
    'a cat without its output in the hook input' => ['cat .claude/rules/tests.md', 'PostToolUse', null],
]);

it("ignores an instruction file outside the project's rules", function (): void {
    $this->hook->handle(RuleHookFixture::nativeLoad('/elsewhere/.claude/rules/php.md'));

    expect(RuleHookFixture::context($this->hook, RuleHookFixture::bash('cat packages/forms/src/Components/TextInput.php | head', $this->root)))->toContain('- php rule');
});

it('loads a rule again after its agent compacts', function (): void {
    $input = RuleHookFixture::bash('cat packages/forms/src/Components/TextInput.php | head', $this->root);
    RuleHookFixture::context($this->hook, $input);

    $this->hook->handle(['session_id' => 'session', 'hook_event_name' => 'PostCompact', 'trigger' => 'auto', 'compact_summary' => '', 'cwd' => $this->root]);

    expect(RuleHookFixture::context($this->hook, $input))->toContain('- php rule');
});

it('answers a failed command as well', function (): void {
    expect(RuleHookFixture::context($this->hook, RuleHookFixture::bash('cat packages/forms/src/Components/TextInput.php | head', $this->root, event: 'PostToolUseFailure')))->toContain('- php rule');
});

it('points to a rule that does not fit beside another, and loads it with the next command that touches it', function (): void {
    $root = RuleHookFixture::project([
        '.claude/rules/php.md' => RuleHookFixture::rule(['packages/*/src/**/*.php'], str_repeat("- php rule\n", 550)),
        '.claude/rules/tests.md' => RuleHookFixture::rule(['packages/*/tests/**'], str_repeat("- tests rule\n", 500)),
        'packages/forms/src/X.php' => "<?php\n",
        'packages/forms/tests/XTest.php' => "<?php\n",
    ]);
    $hook = new RuleHook($root, $root . '-store');

    $first = RuleHookFixture::context($hook, RuleHookFixture::bash('grep -n x packages/forms/src/X.php packages/forms/tests/XTest.php', $root));
    $second = RuleHookFixture::context($hook, RuleHookFixture::bash('cat packages/forms/tests/XTest.php | head', $root));

    new Filesystem()->remove($root);
    new Filesystem()->remove($root . '-store');

    expect($first)->toContain('- php rule')->not->toContain('- tests rule')->toContain('.claude/rules/tests.md')
        ->and(mb_strlen((string) $first))->toBeLessThanOrEqual(10_000)
        ->and($second)->toContain('- tests rule');
});

it('never sends a pointed rule the agent has printed whole with cat', function (): void {
    $root = RuleHookFixture::project([
        '.claude/rules/php.md' => RuleHookFixture::rule(['packages/*/src/**/*.php'], str_repeat("- php rule\n", 550)),
        '.claude/rules/tests.md' => RuleHookFixture::rule(['packages/*/tests/**'], str_repeat("- tests rule\n", 500)),
        'packages/forms/src/X.php' => "<?php\n",
        'packages/forms/tests/XTest.php' => "<?php\n",
    ]);
    $hook = new RuleHook($root, $root . '-store');

    $pointer = RuleHookFixture::context($hook, RuleHookFixture::bash('grep -n x packages/forms/src/X.php packages/forms/tests/XTest.php', $root));
    RuleHookFixture::context($hook, RuleHookFixture::bash('cat .claude/rules/tests.md', $root, response: ['stdout' => mb_trim((string) file_get_contents($root . '/.claude/rules/tests.md'))]));
    $later = RuleHookFixture::context($hook, RuleHookFixture::bash('cat packages/forms/tests/XTest.php | head', $root));

    new Filesystem()->remove($root);
    new Filesystem()->remove($root . '-store');

    expect($pointer)->toContain('cat .claude/rules/tests.md')
        ->and($later)->toBeNull();
});

it('matches a root file named by a dot and one word', function (): void {
    $root = RuleHookFixture::project([
        '.claude/rules/ignore.md' => RuleHookFixture::rule(['/.dockerignore'], "# Ignore rules\n\n- ignore rule\n"),
        '.dockerignore' => "**\n",
    ]);
    $context = RuleHookFixture::context(new RuleHook($root, $root . '-store'), RuleHookFixture::bash('cat .dockerignore | head', $root));

    new Filesystem()->remove($root);
    new Filesystem()->remove($root . '-store');

    expect($context)->toContain('- ignore rule');
});

it('refuses a tool other than Bash', function (): void {
    $this->hook->handle(['session_id' => 'session', 'hook_event_name' => 'PostToolUse', 'tool_name' => 'Read', 'tool_input' => ['file_path' => 'composer.json'], 'cwd' => $this->root]);
})->throws(LogicException::class);

it('refuses an event it is not registered for', function (): void {
    $this->hook->handle(['session_id' => 'session', 'hook_event_name' => 'Stop', 'cwd' => $this->root]);
})->throws(LogicException::class);

it('delivers every rule of this repository whole through a Bash read of a file it covers', function (): void {
    $root = RuleHookFixture::repositoryRoot();
    $store = WorkerDirectory::path() . '/' . uniqid('rule-hook-store-', true);
    $hook = new RuleHook($root, $store);
    $rules = InstructionFiles::ruleFiles();
    $tracked = TrackedFiles::in($root);
    $undelivered = [];

    foreach ($rules as $rule) {
        $content = (string) file_get_contents($root . '/' . $rule);
        preg_match('/\A---\n(.*?)\n---\n(.*)\z/s', $content, $parts);
        $globs = Yaml::parse($parts[1])['paths'];
        $covered = array_values(array_filter($tracked, static fn(string $file): bool => array_any($globs, static fn(string $glob): bool => RuleHook::globMatches($glob, $file))));
        $agent = str_replace('/', '-', $rule);

        foreach ($rules as $other) {
            if ($other !== $rule) {
                $hook->handle(RuleHookFixture::nativeLoad($root . '/' . $other, $agent));
            }
        }

        $context = [] === $covered ? null : RuleHookFixture::context($hook, RuleHookFixture::bash("cat {$covered[0]} | head -1", $root, $agent));

        if (!str_contains((string) $context, mb_trim($parts[2]))) {
            $undelivered[] = $rule . ' (' . mb_strlen($parts[2]) . ' characters)';
        }
    }

    new Filesystem()->remove($store);

    expect($rules)->not->toBe([])
        ->and($undelivered)->toBe([], 'The rule hook could not deliver these whole: a rule must fit within ' . RuleHook::CONTEXT_LIMIT . ' characters with its header, so split it as the Size line of .claude/rules/repository/instructions.md allows: ' . implode(', ', $undelivered));
});

it('runs as a command and reports a failure on STDERR', function (): void {
    $script = RuleHookFixture::repositoryRoot() . '/tests/Architecture/Rules/rule-hook.php';
    $run = static function (string $stdin) use ($script): array {
        $process = proc_open(['php', $script], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        fwrite($pipes[0], $stdin);
        fclose($pipes[0]);
        $stdout = (string) stream_get_contents($pipes[1]);
        $stderr = (string) stream_get_contents($pipes[2]);

        return [$stdout, $stderr, proc_close($process)];
    };
    $session = uniqid('rule-hook-command-', false);

    [$stdout, , $status] = $run((string) json_encode([...RuleHookFixture::bash('cat packages/forms/src/Components/TextInput.php | head -1', RuleHookFixture::repositoryRoot()), 'session_id' => $session]));
    [, $failureStderr, $failureStatus] = $run('not json');

    $state = sys_get_temp_dir() . "/sylament-rule-hook/{$session}.main.json";

    if (is_file($state)) {
        unlink($state);
    }

    expect($status)->toBe(0)
        ->and(json_decode($stdout, true, flags: JSON_THROW_ON_ERROR)['hookSpecificOutput']['additionalContext'])->toContain('.claude/rules/shipped/php.md')
        ->and($failureStatus)->toBe(2)
        ->and($failureStderr)->toContain('rule hook');
});
