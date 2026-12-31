<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Context;

use Psr\Http\Message\ServerRequestInterface;

/**
 * The form field a button was clicked on.
 */
final readonly class FieldContext extends Context implements InputContext
{
    /**
     * @param array<string, mixed> $input What the editor entered after clicking the button
     */
    public function __construct(
        string $table,
        protected string $field,
        protected string $uid,
        protected string $value,
        array $record,
        ServerRequestInterface $request,
        mixed $previous = null,
        protected array $input = [],
    ) {
        parent::__construct($table, $record, $request, $previous);
    }

    public function withPrevious(mixed $previous): self
    {
        return new self(...[...get_object_vars($this), 'previous' => $previous]);
    }

    public function getField(): string
    {
        return $this->field;
    }

    /**
     * @return string The ID of the record. Starts with "NEW" for new records.
     */
    public function getUid(): string
    {
        return $this->uid;
    }

    public function getInput(): array
    {
        return $this->input;
    }

    /**
     * @return string The current value of the field, including changes that have not been saved
     */
    public function getValue(): string
    {
        return $this->value;
    }
}
