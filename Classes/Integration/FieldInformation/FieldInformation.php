<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldInformation;

use Mabolek\Highlevel\Integration\Field\FieldAttribute;

/**
 * Turns an invokable class into a text above one or more backend form fields.
 *
 * The class receives what its __invoke() parameters ask for and returns the text. Nothing is shown if it is empty.
 */
#[\Attribute(\Attribute::TARGET_CLASS | \Attribute::IS_REPEATABLE)]
final readonly class FieldInformation extends FieldAttribute
{
}
