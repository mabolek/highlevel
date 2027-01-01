<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Integration\Field\FieldException;
use Mabolek\Highlevel\Integration\Field\FieldRunner;
use Mabolek\Highlevel\Integration\Field\FileRelations;
use Mabolek\Highlevel\Integration\Field\RecordSaver;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Formatter\OutputFormatter;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Input\InputOption;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Core\Bootstrap;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\ServerRequest;

#[AsCommand('highlevel:button:run', 'Uses a field button for many records')]
final class RunFieldButtonCommand extends Command
{
    /** The service is probably down or does not accept the key. */
    private const MAXIMUM_ERRORS_IN_A_ROW = 10;

    public function __construct(
        private readonly FieldButtonRegistry $registry,
        private readonly FieldRunner $runner,
        private readonly RecordFinder $recordFinder,
        private readonly RecordSaver $saver,
        private readonly FileRelations $fileRelations,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('button', InputArgument::REQUIRED, 'The button, see "highlevel:button:list"')
            ->addArgument(
                'field',
                InputArgument::OPTIONAL,
                'Table and field, such as "tt_content.header". Can be left out if the button has only one.'
            )
            ->addOption('dry-run', null, InputOption::VALUE_NONE, 'Only show the records. The button is not used.')
            ->addOption('limit', null, InputOption::VALUE_REQUIRED, 'How often the button is used at most, or 0', '50')
            ->addOption('language', null, InputOption::VALUE_REQUIRED, 'ID of a language, or "all"', '0')
            ->addOption('after', null, InputOption::VALUE_REQUIRED, 'Only records with a higher UID', '0')
            ->addOption('overwrite', null, InputOption::VALUE_NONE, 'Also use fields that already have a text');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $language = $input->getOption('language');
        $isOverwriting = (bool)$input->getOption('overwrite');

        try {
            $identifier = $this->getButton($input);
            [$table, $field] = explode('.', $this->getTarget($identifier, $input->getArgument('field')));
            $limit = $this->getNumber($input, 'limit');
            $records = $this->recordFinder->find(
                $identifier,
                $table,
                $field,
                !$isOverwriting,
                $language === 'all' ? null : $this->getNumber($input, 'language'),
                $this->getNumber($input, 'after')
            );
        } catch (\InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return Command::INVALID;
        }

        if ($input->getOption('dry-run') === true) {
            return $this->showRecords($io, $table, $field, $records, $limit);
        }

        if (
            $isOverwriting
            && !$io->confirm('This also replaces existing texts. Continue?', !$input->isInteractive())
        ) {
            return Command::SUCCESS;
        }

        Bootstrap::initializeBackendAuthentication();

        return $this->useButton($io, $identifier, $table, $field, $records, $limit);
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function getButton(InputInterface $input): string
    {
        $identifier = (string)$input->getArgument('button');

        if ($this->registry->get($identifier) === null) {
            throw new \InvalidArgumentException(
                'There is no button "' . $identifier . '". Use "highlevel:button:list" to see all of them.',
                1767267895
            );
        }

        if ($this->registry->get($identifier)['fields'] !== []) {
            throw new \InvalidArgumentException(
                'The button "' . $identifier . '" asks for input, so it only works in the backend.',
                1767267928
            );
        }

        return $identifier;
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function getTarget(string $identifier, ?string $target): string
    {
        // Only texts: a mistake could fill the storage with files.
        $targets = array_values(array_filter(
            $this->registry->getTargets($identifier),
            static fn(string $target): bool => !FileRelations::isFileField(...explode('.', $target))
        ));

        if ($target === null && count($targets) === 1) {
            return $targets[0];
        }

        if ($target === null || !in_array($target, $targets, true)) {
            throw new \InvalidArgumentException(
                ($target === null ? 'Which field?' : 'The button does not belong to "' . $target . '".')
                . ' Available: ' . implode(', ', $targets) . '.',
                1767267896
            );
        }

        return $target;
    }

    /**
     * @throws \InvalidArgumentException
     */
    private function getNumber(InputInterface $input, string $option): int
    {
        $value = (string)$input->getOption($option);

        if (!ctype_digit($value)) {
            throw new \InvalidArgumentException(
                '"--' . $option . '" must be a number, but it is "' . $value . '".',
                1767267897
            );
        }

        return (int)$value;
    }

    /**
     * @param iterable<array<string, mixed>> $records
     */
    private function showRecords(SymfonyStyle $io, string $table, string $field, iterable $records, int $limit): int
    {
        $total = 0;

        foreach ($records as $record) {
            $total++;

            if ($limit === 0 || $total <= $limit) {
                $this->writeRecord($io, $table, $record, (string)$record[$field]);
            }
        }

        $io->success(
            'The button can be used for ' . $total . ' record(s).'
            . ($limit > 0 && $total > $limit ? ' This run would stop after ' . $limit . '.' : '')
        );

        return Command::SUCCESS;
    }

    /**
     * Saves each text right away, so that nothing is lost and paid for twice if the command is interrupted.
     *
     * @param iterable<array<string, mixed>> $records
     */
    private function useButton(
        SymfonyStyle $io,
        string $identifier,
        string $table,
        string $field,
        iterable $records,
        int $limit,
    ): int {
        $changed = 0;
        $unchanged = 0;
        $failed = 0;
        $errorsInARow = 0;
        $lastUid = 0;
        $stoppedBecause = '';

        foreach ($records as $record) {
            if ($limit > 0 && $changed + $unchanged + $failed >= $limit) {
                $stoppedBecause = 'There are more records.';

                break;
            }

            if ($errorsInARow >= self::MAXIMUM_ERRORS_IN_A_ROW) {
                $stoppedBecause = 'Stopped after ' . $errorsInARow . ' errors in a row.';

                break;
            }

            $lastUid = (int)$record['uid'];
            $oldValue = (string)$record[$field];

            try {
                $newValue = $this->runner->run(
                    $this->registry,
                    $identifier,
                    $this->createContext($table, $field, $record)
                );

                if ($newValue === null) {
                    $unchanged++;
                    $errorsInARow = 0;
                    $this->writeRecord($io, $table, $record, 'Nothing to do');

                    continue;
                }

                $this->fileRelations->check([], $newValue);
                $newValue = (string)$newValue;

                if ($newValue === '' || $newValue === $oldValue) {
                    $unchanged++;
                } else {
                    $this->saver->save($table, $field, $lastUid, $newValue);
                    $changed++;
                }

                $this->writeRecord($io, $table, $record, $newValue === '' ? 'No text' : $newValue);
                $errorsInARow = 0;
            } catch (FieldException $exception) {
                $failed++;
                $errorsInARow++;
                $this->writeRecord($io, $table, $record, $exception->getMessage(), 'error');
            }
        }

        $io->newLine();
        $io->writeln($changed . ' changed, ' . $unchanged . ' unchanged, ' . $failed . ' failed');

        if ($stoppedBecause !== '') {
            $io->note($stoppedBecause . ' Continue with --after=' . $lastUid . '.');
        }

        return $failed > 0 ? Command::FAILURE : Command::SUCCESS;
    }

    private function createContext(string $table, string $field, array $record): FieldContext
    {
        return new FieldContext(
            $table,
            $field,
            (string)$record['uid'],
            (string)$record[$field],
            $record,
            (new ServerRequest())->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
        );
    }

    private function writeRecord(
        SymfonyStyle $io,
        string $table,
        array $record,
        string $text,
        string $style = 'info',
    ): void {
        $io->writeln(sprintf(
            '<%s>%d</> %s: %s',
            $style,
            $record['uid'],
            OutputFormatter::escape(strip_tags(BackendUtility::getRecordTitle($table, $record))),
            OutputFormatter::escape($text)
        ));
    }
}
