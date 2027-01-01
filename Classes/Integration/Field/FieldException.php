<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Localization\LocalizedException;

/**
 * The value of a field integration could not be loaded. The message can be shown to editors: technical
 * details are only in the TYPO3 log.
 */
final class FieldException extends LocalizedException
{
}
