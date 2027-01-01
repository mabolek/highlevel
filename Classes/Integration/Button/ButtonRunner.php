<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Context\FolderContext;
use Mabolek\Highlevel\Integration\Field\FieldException;
use Mabolek\Highlevel\Integration\Field\FieldRunner;
use Mabolek\Highlevel\Integration\Field\FileRelations;
use Mabolek\Highlevel\Integration\Field\RecordSaver;
use Mabolek\Highlevel\Integration\Field\RecordSchema;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Resource\File;

/**
 * Uses a button for one record or folder, and saves the result.
 */
final readonly class ButtonRunner
{
    /** The value used StopQuietly. */
    private const STOPPED = ['isChanged' => false, 'text' => '', 'isStopped' => true];

    public function __construct(
        private ButtonRegistry $registry,
        private ButtonRecords $records,
        private FieldRunner $runner,
        private RecordSaver $saver,
        private RecordSchema $schema,
        private FileRelations $fileRelations,
    ) {
    }

    /**
     * @return array{isChanged: bool, text: string, isStopped?: bool}
     */
    public function runForFolder(
        string $identifier,
        string $folder,
        array $input,
        ServerRequestInterface $request,
    ): array {
        return $this->runWithoutField(
            $identifier,
            new FolderContext($this->records->findFolder($folder), $input, $request)
        );
    }

    /**
     * @param bool $onlyEmpty Keep the record as it is if the field is filled. Somebody else can do that while the
     *     button is used for a long list.
     * @return array{isChanged: bool, text: string, isStopped?: bool}
     * @throws AccessDeniedException
     */
    public function runForRecord(
        string $identifier,
        string $table,
        int $uid,
        array $input,
        ServerRequestInterface $request,
        bool $onlyEmpty,
    ): array {
        $button = $this->registry->get($identifier) ?? [];
        $record = BackendUtility::getRecordWSOL($table, $uid) ?? [];

        if (!$this->records->isAvailable($button, $table, $record)) {
            throw new AccessDeniedException('Access denied.', 1767267926);
        }

        $field = $button['field'];
        $context = new FieldContext(
            $table,
            $field,
            (string)$record['uid'],
            $field === '' ? '' : (string)$record[$field],
            $record,
            $request,
            input: $input
        );

        return match (true) {
            $field === '' => $this->runWithoutField($identifier, $context),
            FileRelations::isFileField($table, $field) => $this->runForFiles($identifier, $context, $onlyEmpty),
            default => $this->runForText($identifier, $context, $onlyEmpty),
        };
    }

    private function runWithoutField(string $identifier, Context $context): array
    {
        $result = $this->runner->run($this->registry, $identifier, $context);

        return match (true) {
            $result === null => self::STOPPED,
            $result instanceof File => ['isChanged' => true, 'text' => $result->getName()],
            default => ['isChanged' => false, 'text' => $result],
        };
    }

    private function runForText(string $identifier, FieldContext $context, bool $onlyEmpty): array
    {
        $oldText = $context->getValue();

        if ($onlyEmpty && $oldText !== '') {
            return ['isChanged' => false, 'text' => $oldText];
        }

        $text = $this->runner->run($this->registry, $identifier, $context);

        if ($text === null) {
            return self::STOPPED;
        }

        if ($text instanceof File) {
            throw new FieldException('This field needs a text, but got a file.', 1767267959);
        }

        $isChanged = $text !== '' && $text !== $oldText;

        if ($isChanged) {
            $this->saver->save(
                $context->getTable(),
                $context->getField(),
                (int)$context->getUid(),
                $text
            );
        }

        return ['isChanged' => $isChanged, 'text' => $text];
    }

    private function runForFiles(string $identifier, FieldContext $context, bool $onlyEmpty): array
    {
        // The value of a field with files is their number.
        $numberOfFiles = (int)$context->getValue();

        if ($onlyEmpty && $numberOfFiles > 0) {
            return ['isChanged' => false, 'text' => ''];
        }

        $configuration = $this->schema->getFieldConfiguration(
            $context->getTable(),
            $context->getField(),
            $context->getRecord()
        ) ?? [];

        // Checked first, so that no file is created that cannot be added.
        $this->fileRelations->checkNumber($configuration, $numberOfFiles);
        $file = $this->runner->run($this->registry, $identifier, $context);

        if ($file === null) {
            return self::STOPPED;
        }

        $this->fileRelations->check($configuration, $file);

        if (!$file instanceof File) {
            return ['isChanged' => false, 'text' => $file];
        }

        $this->fileRelations->add($context->getTable(), $context->getField(), $context->getRecord(), $file);

        return ['isChanged' => true, 'text' => $file->getName()];
    }
}
