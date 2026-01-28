<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Callback;

use Mabolek\Highlevel\Instruction\CompositeTypeTrait;
use Mabolek\Highlevel\Instruction\Implementation\AbstractImplementation;

/**
 * The most basic callable class for instructions. All callbacks should extend this class.
 *
 * @phpstan-ignore complexity.classLike
 */
abstract class GenericCallback
{
    use CompositeTypeTrait;

    /**
     * The originating instruction of this callback.
     */
    private AbstractImplementation $instruction;

    /**
     * The arguments passed to the callback during invocation.
     *
     * @var mixed[]
     * @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection
     */
    private array $invokedArguments;

    /**
     * Returns the originating instruction of this callback.
     */
    public function getInstruction(): AbstractImplementation
    {
        return $this->instruction;
    }

    /**
     * Sets the originating instruction of this callback.
     */
    protected function setInstruction(AbstractImplementation $instruction): void
    {
        $this->instruction = $instruction;
    }

    /**
     * Returns the arguments passed to the callback during invocation.
     *
     * @return mixed[]
     * @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection
     */
    public function getInvokedArguments(): array
    {
        return $this->invokedArguments;
    }

    /**
     * Sets the arguments passed to the callback during invocation.
     *
     * @param mixed[] $invokedArguments
     * @noinspection PhpPluralMixedCanBeReplacedWithArrayInspection
     */
    public function setInvokedArguments(array $invokedArguments): void
    {
        $this->invokedArguments = $invokedArguments;
    }
}
