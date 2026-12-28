<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Context;

use Psr\Http\Message\ServerRequestInterface;

/**
 * The content element that is being rendered.
 */
final readonly class ElementContext extends Context
{
    /**
     * @param array<string, mixed> $input What the editor entered in the fields of the content element
     * @param string $itemId The identifier from the URL on a single view page. Comes from the visitor.
     * @param int $page The current page of a list with pagination, starting with 1
     * @param int $itemsPerPage Zero without pagination
     */
    public function __construct(
        string $table,
        array $record,
        ServerRequestInterface $request,
        public array $input,
        public string $itemId = '',
        public int $page = 1,
        public int $itemsPerPage = 0,
        mixed $previous = null,
    ) {
        parent::__construct($table, $record, $request, $previous);
    }

    public function withPrevious(mixed $previous): self
    {
        return new self(...[...get_object_vars($this), 'previous' => $previous]);
    }
}
