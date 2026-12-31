<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Context;

use Psr\Http\Message\ServerRequestInterface;

/**
 * The dashboard widget that is being rendered. It has no record.
 */
final readonly class DashboardWidgetContext extends Context implements InputContext
{
    /**
     * @param array<string, mixed> $input What the user entered in the settings of the widget
     */
    public function __construct(
        ServerRequestInterface $request,
        protected array $input,
        mixed $previous = null,
    ) {
        parent::__construct('', [], $request, $previous);
    }

    public function withPrevious(mixed $previous): self
    {
        return new self($this->request, $this->input, $previous);
    }

    /**
     * @return array<string, mixed> What the user entered in the settings of the widget
     */
    public function getInput(): array
    {
        return $this->input;
    }
}
