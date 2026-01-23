<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction\Callback;

use Mabolek\Highlevel\Instruction\InstructionRuntimeException;

/**
 * A callback that decodes a base64 encoded string.
 */
class Base64DecodeCallback extends GenericStringToStringCallback
{
    public function __invoke(string $string): string
    {
        $this->setInvokedArguments([$string]);

        $decodedString = base64_decode($string, true);

        if ($decodedString === false) {
            throw new InstructionRuntimeException(
                'Failed to decode base64 string. Input contains character from outside the base64 alphabet.',
                1399527885,
            );
        }

        return $decodedString;
    }
}
