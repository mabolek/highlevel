<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

use Mabolek\Highlevel\Context\Context;
use TYPO3\CMS\Core\Resource\File;

/**
 * Supplies the arguments that the __invoke() method of an integration class asks for.
 */
final readonly class ArgumentResolver
{
    public function __construct(
        private FileResolver $fileResolver,
    ) {
    }

    /**
     * @param list<string> $parameters Parameter types
     * @param string $value What a string parameter receives
     */
    public function resolve(array $parameters, Context $context, string $value): array
    {
        return array_map(
            fn(string $type): mixed => match (true) {
                $type === 'string' => $value,
                $type === File::class => $this->fileResolver->resolve($context),
                $context instanceof $type => $context,
            },
            $parameters
        );
    }
}
