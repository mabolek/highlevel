<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Context;

use Psr\Http\Message\ServerRequestInterface;

/**
 * The content element that is being rendered.
 */
final readonly class ContentElementContext extends Context implements InputContext, ItemContext, PaginationContext
{
    /**
     * @param array<string, mixed> $input What the editor entered in the fields of the content element
     * @param string $itemId The identifier from the URL on a single view page. Comes from the visitor.
     * @param int $pageNumber The current page of a list with pagination, starting with 1
     * @param int $itemsPerPage Zero without pagination
     */
    public function __construct(
        string $table,
        array $record,
        ServerRequestInterface $request,
        protected array $input,
        protected string $itemId = '',
        protected int $pageNumber = 1,
        protected int $itemsPerPage = 0,
        mixed $previous = null,
    ) {
        parent::__construct($table, $record, $request, $previous);
    }

    public function withPrevious(mixed $previous): self
    {
        return new self(...[...get_object_vars($this), 'previous' => $previous]);
    }

    /**
     * @return array<string, mixed> What the editor entered in the fields of the content element
     */
    public function getInput(): array
    {
        return $this->input;
    }

    /**
     * @return string The identifier from the URL on a single view page. Comes from the visitor.
     */
    public function getItemId(): string
    {
        return $this->itemId;
    }

    /**
     * @return int The current page of a list with pagination, starting with 1
     */
    public function getPageNumber(): int
    {
        return $this->pageNumber;
    }

    /**
     * @return int Zero without pagination
     */
    public function getItemsPerPage(): int
    {
        return $this->itemsPerPage;
    }
}
