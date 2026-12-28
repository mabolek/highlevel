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
        protected string $table,
        protected array $record,
        protected ServerRequestInterface $request,
        protected mixed $previous = null,
    ) {
    }

    abstract public function withPrevious(mixed $previous): self;

    public function getTable(): string
    {
        return $this->table;
    }

    /**
     * @return array The saved row, or an empty array for new records
     */
    public function getRecord(): array
    {
        return $this->record;
    }

    public function getRequest(): ServerRequestInterface
    {
        return $this->request;
    }

    /**
     * @return mixed The result of the previous step, or null outside of and in the first of "!Steps"
     */
    public function getPrevious(): mixed
    {
        return $this->previous;
    }

    /**
     * Everything except the request. If two contexts return the same, values cannot tell them apart.
     *
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return array_diff_key(get_object_vars($this), ['request' => true]);
    }
}
