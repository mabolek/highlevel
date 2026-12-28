<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

/**
 * Turns an invokable class that returns an array into a content element that shows a single item, rendered with a Fluid
 * template from Resources/Private/ContentElements/ in the same extension.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class ItemContentElement extends ContentElement
{
}
