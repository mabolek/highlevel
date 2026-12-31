<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Context;

/**
 * Implemented by contexts of integrations with input fields.
 */
interface InputContext
{
    /**
     * @return array<string, mixed> What the user entered in the fields
     */
    public function getInput(): array;
}
