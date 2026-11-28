<?php

declare(strict_types=1);

namespace Sylament\Tests\Fixtures\Panels\Plugins;

use Sylament\Panels\Resources\ResourceRegistry;
use Sylament\Tests\Fixtures\Panels\Resources\PanelNamingArticleResource;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;

/**
 * Prints the greeting of the {@see GreetingPlugin} that `get()` finds without a panel (`greeting`), or the id of the
 * panel the panel-naming resource answers for (`resource-panel`).
 */
#[AsCommand(name: 'fixtures:panels:greeting')]
final class GreetingCommand extends Command
{
    public function __construct(
        private readonly ResourceRegistry $resources,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('subject', InputArgument::REQUIRED);
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $output->writeln($input->getArgument('subject') === 'resource-panel'
            ? $this->resources->get(PanelNamingArticleResource::class)->getPanel()->getId()
            : GreetingPlugin::get()->getGreeting());

        return Command::SUCCESS;
    }
}
