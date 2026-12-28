<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Context;

use Psr\Http\Message\ServerRequestInterface;

/**
 * What a value can know about the situation it is resolved in.
 */
abstract readonly class Context
{
    /**
     * @param array $record The saved row, or an empty array for new records
     * @param mixed $previous The result of the previous step, or null outside of and in the first of "!Steps"
     */
    public function __construct(
        public string $table,
        public array $record,
        public ServerRequestInterface $request,
        public mixed $previous = null,
    ) {
    }

    abstract public function withPrevious(mixed $previous): self;
}
