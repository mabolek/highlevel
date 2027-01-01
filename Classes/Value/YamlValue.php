<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

/**
 * Makes a class available in Configuration/Highlevel.yaml as "!Name". The other keys in YAML are constructor arguments.
 * There are two types of classes:
 *
 * - A ValueProvider gives you a value without needing one first, such as a setting or the response of a service.
 * - A ValueTransformer needs a value and turns it into another one, such as a shorter text or a saved file. It gets
 *   "value" from YAML, or the result of the previous step.
 */
#[\Attribute(\Attribute::TARGET_CLASS)]
final readonly class YamlValue
{
    /**
     * @param bool $usesAllKeys For a ValueTransformer without arguments: everything below the tag is the value
     * @throws \InvalidArgumentException
     */
    public function __construct(
        public string $name,
        public bool $usesAllKeys = false,
    ) {
        if (preg_match('/^[A-Za-z][\w.:-]*$/', $name) !== 1) {
            throw new \InvalidArgumentException('"' . $name . '" is not a valid name for a value.', 1767267821);
        }
    }
}
