<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use TYPO3\CMS\Core\DataHandling\DataHandler;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final readonly class RecordSaver
{
    /**
     * DataHandler takes care of the history, the cache of pages, and everything else that happens in a form.
     *
     * @throws FieldException
     */
    public function save(string $table, string $field, int $uid, string $value): void
    {
        $dataHandler = GeneralUtility::makeInstance(DataHandler::class);
        $dataHandler->start([$table => [$uid => [$field => $value]]], []);
        $dataHandler->process_datamap();

        if ($dataHandler->errorLog !== []) {
            throw new FieldException(
                'The text could not be saved: %s',
                1767267898,
                [implode(' ', $dataHandler->errorLog)]
            );
        }
    }
}
