<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Core\Attribute\AsNonSchedulableCommand;

#[AsCommand('highlevel:button:list', 'Lists all field buttons and the fields they belong to')]
#[AsNonSchedulableCommand]
final class ListFieldButtonsCommand extends Command
{
    public function __construct(
        private readonly FieldButtonRegistry $registry,
    ) {
        parent::__construct();
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $rows = [];

        foreach ($this->registry->all() as $identifier => $button) {
            $label = $GLOBALS['LANG']->sL($button['label']);
            $rows[] = [
                $identifier,
                $label !== '' ? $label : $button['label'],
                implode("\n", $this->registry->getTargets($identifier)),
            ];
        }

        $io->table(['Button', 'Label', 'Fields'], $rows);

        return Command::SUCCESS;
    }
}
