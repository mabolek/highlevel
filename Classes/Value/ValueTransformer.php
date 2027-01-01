<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value;

/**
 * A value that is made from another one, such as a shorter text or a saved file. The class needs this method:
 *
 *     public function __invoke(string $value): string
 *
 * The type of the first parameter says what the class can work with: string, array, File, a combination such as
 * string|File, or mixed. Numbers are passed as text. A second parameter can ask for a context.
 *
 * In PHP, a transformer works like a function: (new Trim())(' text ').
 */
interface ValueTransformer
{
}
