<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\File;

use TYPO3\CMS\Core\Resource\MimeTypeDetector;

/**
 * Finds out which file extensions fit to a content.
 */
final readonly class ExtensionDetector
{
    /** TYPO3 knows several extensions for these types. The first one is not always the usual one. */
    private const USUAL_EXTENSIONS = ['image/jpeg' => 'jpg', 'image/svg+xml' => 'svg', 'text/plain' => 'txt'];

    public function __construct(
        private MimeTypeDetector $mimeTypeDetector,
    ) {
    }

    /**
     * @return list<string> The usual one first. Empty if the type is not known
     */
    public function detect(string $content): array
    {
        $mimeType = (string)(new \finfo(FILEINFO_MIME_TYPE))->buffer($content);
        $usual = self::USUAL_EXTENSIONS[$mimeType] ?? null;

        return array_values(array_unique([
            ...($usual === null ? [] : [$usual]),
            ...$this->mimeTypeDetector->getFileExtensionsForMimeType($mimeType),
        ]));
    }
}
