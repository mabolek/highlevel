<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Context;

use Psr\Http\Message\ServerRequestInterface;

/**
 * The form field a button was clicked on.
 */
final readonly class FieldContext extends Context
{
    public function __construct(
        string $table,
        public string $field,
        public string $uid,
        public string $value,
        array $record,
        ServerRequestInterface $request,
        mixed $previous = null,
    ) {
        parent::__construct($table, $record, $request, $previous);
    }

    public function withPrevious(mixed $previous): self
    {
        return new self(...[...get_object_vars($this), 'previous' => $previous]);
    }
}
