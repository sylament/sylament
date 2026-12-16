<?php

declare(strict_types=1);

namespace Sylament\Support\Commands;

use Sylament\Support\Checks\CheckRunner;
use Sylament\Support\Checks\Finding;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

/**
 * @internal
 */
#[AsCommand(name: 'sylament:check', description: "Check the application's Sylament setup, changing nothing")]
class CheckCommand extends Command
{
    public function __construct(
        private readonly CheckRunner $checkRunner,
    ) {
        parent::__construct();
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $findings = $this->checkRunner->run($io);

        if (Finding::hasError($findings)) {
            return self::FAILURE;
        }

        if ($findings === []) {
            $io->success('Sylament is set up: no check found anything.');
        }

        return self::SUCCESS;
    }
}
