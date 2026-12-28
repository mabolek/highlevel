<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Attribute;

/**
 * Makes a class available in Configuration/Highlevel.yaml as "!Name". Works for two kinds of classes:
 *
 * - Classes with an __invoke() method like those used with #[FieldButton]. A string parameter receives "value".
 * - Classes that implement ValueProvider, for full control.
 *
 * The other YAML keys are constructor arguments.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class YamlObject
{
    public function __construct(
        public string $name,
    ) {
        if (preg_match('/^[A-Za-z][\w.:-]*$/', $name) !== 1) {
            throw new \InvalidArgumentException('"' . $name . '" is not a valid #[YamlObject] name.', 1767267821);
        }
    }
}
