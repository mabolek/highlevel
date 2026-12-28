<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\DependencyInjection;

/**
 * What an integration offers to the values inside it. Used to find mistakes in YAML when the cache is flushed.
 */
final readonly class ValueScope
{
    /**
     * @param list<string> $parameters What __invoke() of a class can ask for, such as FieldContext::class
     * @param list<class-string> $unavailable Objects that make no sense here
     * @param list<string> $inputFields Fields that "!Input" can read
     */
    public function __construct(
        public array $parameters,
        public array $unavailable = [],
        public array $inputFields = [],
    ) {
    }
}
