<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Localization;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;

/**
 * Every text in YAML that starts with "LLL:" becomes one of these.
 */
final readonly class Label implements ValueProvider, CacheKeyPart
{
    public function __construct(
        private LanguageServices $languageServices,
        private string $label,
    ) {
    }

    /**
     * Whether a configured text stands for a label
     */
    public static function isLabel(mixed $text): bool
    {
        return is_string($text) && str_starts_with($text, 'LLL:');
    }

    /**
     * @throws LocalizedException If it does not exist, because nobody would notice an empty text in a request
     */
    public function resolve(Context $context): string
    {
        $text = $this->languageServices->get($context->getRequest())->sL($this->label);

        return $text !== ''
            ? $text
            : throw new LocalizedException('There is no label "%s".', 1767267955, [$this->label]);
    }

    public function getCacheKeyPart(Context $context): string
    {
        return $this->resolve($context);
    }
}
