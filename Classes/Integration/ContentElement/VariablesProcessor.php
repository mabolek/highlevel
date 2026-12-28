<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Hands the loaded data to the template. FLUIDTEMPLATE has no other way to receive arrays from PHP.
 */
final class VariablesProcessor implements DataProcessorInterface
{
    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData,
    ): array {
        return [...$processedData, ...$processorConfiguration['variables']];
    }
}
