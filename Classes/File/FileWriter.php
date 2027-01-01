<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\File;

use Mabolek\Highlevel\Localization\LocalizedException;
use TYPO3\CMS\Core\Resource\Enum\DuplicationBehavior;
use TYPO3\CMS\Core\Resource\Exception\FolderDoesNotExistException;
use TYPO3\CMS\Core\Resource\File;
use TYPO3\CMS\Core\Resource\Folder;
use TYPO3\CMS\Core\Resource\MimeTypeDetector;
use TYPO3\CMS\Core\Resource\ResourceFactory;
use TYPO3\CMS\Core\Resource\StorageRepository;
use TYPO3\CMS\Core\Utility\GeneralUtility;

/**
 * Adds files to a storage. TYPO3 checks what the user may do, and which types of files are allowed.
 */
final readonly class FileWriter
{
    private const MAXIMUM_LENGTH_OF_NAME = 80;

    public function __construct(
        private ResourceFactory $resourceFactory,
        private StorageRepository $storageRepository,
        private MimeTypeDetector $mimeTypeDetector,
        private ExtensionDetector $extensionDetector,
    ) {
    }

    /**
     * Whether the editor can add files to the folder
     */
    public static function isWritable(Folder $folder): bool
    {
        return $folder->checkActionPermission('write')
            && $folder->getStorage()->checkUserActionPermission('add', 'File');
    }

    /**
     * Never replaces a file: a number is added to the name if it exists already.
     *
     * @param string $name Any text. The extension is added if it is missing.
     * @param array<string, string> $metadata Field => text
     * @throws LocalizedException
     */
    public function write(string $content, string $name, Folder $folder, array $metadata = []): File
    {
        if ($content === '') {
            throw new LocalizedException('There is no content for the file.', 1767267914);
        }

        $unknown = array_diff_key($metadata, $GLOBALS['TCA']['sys_file_metadata']['columns']);

        if ($unknown !== []) {
            throw new LocalizedException(
                'Files have no metadata called "%s".',
                1767267915,
                [implode('", "', array_keys($unknown))]
            );
        }

        $temporaryFile = GeneralUtility::tempnam('highlevel-');

        try {
            GeneralUtility::writeFile($temporaryFile, $content);
            $file = $folder->getStorage()->addFile(
                $temporaryFile,
                $folder,
                $this->createName($name, $content),
                DuplicationBehavior::RENAME
            );
        } finally {
            GeneralUtility::unlink_tempfile($temporaryFile);
        }

        if ($metadata !== []) {
            $file->getMetaData()->add($metadata)->save();
        }

        return $file;
    }

    /**
     * Creates the folder if it does not exist.
     *
     * @param string $identifier Such as "1:/images/generated/"
     * @throws LocalizedException
     */
    public function getFolder(string $identifier): Folder
    {
        if (preg_match('#^(\d+):/(.*)$#', $identifier, $matches) !== 1) {
            throw new LocalizedException(
                '"%s" is no folder. It must look like "1:/images/".',
                1767267916,
                [$identifier]
            );
        }

        try {
            return $this->resourceFactory->getFolderObjectFromCombinedIdentifier($identifier);
        } catch (FolderDoesNotExistException) {
            return $this->createFolder((int)$matches[1], $matches[2]);
        }
    }

    private function createFolder(int $storageUid, string $path): Folder
    {
        $storage = $this->storageRepository->findByUid($storageUid) ?? throw new LocalizedException(
            'There is no file storage with the UID %s.',
            1767267917,
            [$storageUid]
        );
        // Not the first folder of the user, but the one that all identifiers start with
        $folder = $storage->getRootLevelFolder(false);

        foreach (GeneralUtility::trimExplode('/', $path, true) as $name) {
            $folder = $folder->hasFolder($name)
                ? $folder->getSubfolder($name)
                : $storage->createFolder($name, $folder);
        }

        return $folder;
    }

    private function createName(string $name, string $content): string
    {
        $extensions = $this->extensionDetector->detect($content);
        $extension = $extensions[0] ?? '';
        $nameExtension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
        $nameTypes = $this->mimeTypeDetector->getMimeTypesForFileExtension($nameExtension);

        // Only if it is known, because names can also be sentences.
        if ($nameTypes !== []) {
            $name = pathinfo($name, PATHINFO_FILENAME);

            if (in_array($nameExtension, $extensions, true) || $this->canBeText($extension, $nameTypes)) {
                $extension = $nameExtension;
            }
        }

        $name = trim(
            mb_substr((string)preg_replace('/[^\pL\pN]+/u', '-', $name), 0, self::MAXIMUM_LENGTH_OF_NAME),
            '-'
        );

        return ($name === '' ? 'file' : $name) . ($extension === '' ? '' : '.' . $extension);
    }

    /**
     * The content of a CSV or JSON file can look like any other text. TYPO3 checks again whether the extension fits.
     *
     * @param list<string> $nameTypes
     */
    private function canBeText(string $extension, array $nameTypes): bool
    {
        return $extension === 'txt' && preg_grep('#^(text|application)/#', $nameTypes) !== [];
    }
}
