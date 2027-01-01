<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Data\NestedArray;
use Mabolek\Highlevel\Data\TemplateVariables;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Fills in "{name}" and "{event.name}" in a text, for example in a prompt for an AI service. Nothing is escaped. Use
 * FluidTemplate for HTML, conditions, and loops.
 */
#[YamlValue('TextTemplate')]
final readonly class TextTemplate implements ValueTransformer
{
    public function __construct(
        private string|ValueProvider $template,
    ) {
    }

    public function __invoke(mixed $value, Context $context): string
    {
        $variables = new NestedArray(TemplateVariables::create($value));

        // In one go, so that nothing is filled in inside of the values.
        return (string)preg_replace_callback(
            '/\{(\w+(?:\.\w+)*)\}/u',
            static fn(array $matches): string => $variables->has($matches[1]) && $variables->find($matches[1]) === null
                ? ''
                : $variables->string($matches[1]),
            ValueResolver::text($this->template, $context)
        );
    }
}
