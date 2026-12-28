<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

/**
 * Makes a class available in Configuration/Highlevel.yaml as "!Name". Works for two kinds of classes:
 *
 * - Classes with an __invoke() method like those used with #[FieldButton]. A string parameter receives "value".
 * - Classes that implement ValueProvider, for full control.
 *
 * The other YAML keys are constructor arguments.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class YamlValue
{
    public function __construct(
        public string $name,
    ) {
        if (preg_match('/^[A-Za-z][\w.:-]*$/', $name) !== 1) {
            throw new \InvalidArgumentException('"' . $name . '" is not a valid #[YamlValue] name.', 1767267821);
        }
    }
}
