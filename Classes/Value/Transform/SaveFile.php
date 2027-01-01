<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Context\FolderContext;
use Mabolek\Highlevel\File\FileWriter;
use Mabolek\Highlevel\Localization\LocalizedException;
use Mabolek\Highlevel\Value\FileResolver;
use Mabolek\Highlevel\Value\Precondition;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Resource\DefaultUploadFolderResolver;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;

/**
 * Saves the content as a new file and returns the file. Only for buttons, because everything else is loaded without
 * somebody asking for it.
 */
#[YamlValue('SaveFile')]
final readonly class SaveFile implements ValueTransformer, Precondition
{
    /**
     * @param string|ValueProvider $name Any text. The extension is added if it is missing.
     * @param string $folder Such as "1:/images/generated/". It is created if it does not exist. If it is empty, the
     *     file goes next to the file or into the folder that was clicked, or else where uploads of the editor go.
     * @param array<string, mixed> $metadata Field => text
     */
    public function __construct(
        private FileWriter $fileWriter,
        private FileResolver $fileResolver,
        private DefaultUploadFolderResolver $uploadFolderResolver,
        private string|ValueProvider $name,
        private string $folder = '',
        private array $metadata = [],
    ) {
    }

    public function __invoke(string|File $value, Context $context): File
    {
        return $this->fileWriter->write(
            $value instanceof File ? $value->getContents() : $value,
            ValueResolver::text($this->name, $context),
            $this->findFolder($context),
            array_map(static fn(mixed $text): string => ValueResolver::text($text, $context), $this->metadata)
        );
    }

    public function checkPrecondition(Context $context): void
    {
        $folder = $this->findFolder($context);

        if (!FileWriter::isWritable($folder)) {
            throw new LocalizedException(
                'You cannot add files to the folder "%s".',
                1767267918,
                [$folder->getName()]
            );
        }
    }

    private function findFolder(Context $context): Folder
    {
        return match (true) {
            $this->folder !== '' => $this->fileWriter->getFolder($this->folder),
            $context instanceof FolderContext => $context->getFolder(),
            isset(FileResolver::FIELDS[$context->getTable()]) => $this->findFolderOfFile($context),
            $context instanceof FieldContext => $this->findUploadFolder($context),
            default => throw new \LogicException('Files can only be saved by buttons.', 1767267919),
        };
    }

    private function findFolderOfFile(Context $context): Folder
    {
        $folder = $this->fileResolver->resolve($context)->getParentFolder();

        return $folder instanceof Folder
            ? $folder
            : throw new LocalizedException('You do not have access to this folder.', 1767267920);
    }

    private function findUploadFolder(FieldContext $context): Folder
    {
        $record = $context->getRecord();
        $pageId = (int)($record[$context->getTable() === 'pages' ? 'uid' : 'pid'] ?? 0);
        $folder = $this->uploadFolderResolver->resolve(
            $GLOBALS['BE_USER'],
            $pageId,
            $context->getTable(),
            $context->getField()
        );

        return $folder instanceof Folder
            ? $folder
            : throw new LocalizedException('There is no folder for uploads.', 1767267921);
    }
}
