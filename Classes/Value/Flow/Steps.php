<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Flow;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\Precondition;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;

/**
 * Runs values from first to last. Each step can read the result of the one before it through Previous.
 */
#[YamlValue('Steps')]
final readonly class Steps implements ValueProvider, Precondition
{
    /**
     * @param non-empty-list<ValueProvider> $steps
     */
    public function __construct(
        private array $steps,
    ) {
    }

    public function resolve(Context $context): mixed
    {
        $this->checkPrecondition($context);

        foreach ($this->steps as $step) {
            $context = $context->withPrevious($step->resolve($context));
        }

        return $context->getPrevious();
    }

    public function checkPrecondition(Context $context): void
    {
        foreach ($this->steps as $step) {
            if ($step instanceof Precondition) {
                $step->checkPrecondition($context);
            }
        }
    }
}
