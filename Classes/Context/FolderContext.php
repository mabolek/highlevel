<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Context;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Resource\Folder;

/**
 * The folder in the Media module that a button was clicked on. It has no record.
 */
final readonly class FolderContext extends Context implements InputContext
{
    /**
     * @param array<string, mixed> $input What the editor entered after clicking the button
     */
    public function __construct(
        protected Folder $folder,
        protected array $input,
        ServerRequestInterface $request,
        mixed $previous = null,
    ) {
        parent::__construct('', [], $request, $previous);
    }

    public function withPrevious(mixed $previous): self
    {
        return new self($this->folder, $this->input, $this->request, $previous);
    }

    public function getFolder(): Folder
    {
        return $this->folder;
    }

    public function getInput(): array
    {
        return $this->input;
    }

    public function toArray(): array
    {
        return [...parent::toArray(), 'folder' => $this->folder->getCombinedIdentifier()];
    }
}
