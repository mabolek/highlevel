<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Instruction;

use TYPO3\CMS\Core\Domain\Page;
use TYPO3\CMS\Core\Domain\Record;
use TYPO3\CMS\Core\Package\Package;
use TYPO3\CMS\Core\Site\Entity\Site;

/**
 * Context for an instruction. Updated during initialization and execution.
 */
class InstructionContext
{
    public function __construct(
        private readonly ?Package $package = null,
        private readonly ?Record $record = null,
        private readonly ?Page $page = null,
        private readonly ?Site $site = null,
    ) {}

    public function update(InstructionContext $updatedContext): InstructionContext
    {
        return new self(
            package: $updatedContext->getPackage() ?? $this->package,
            record: $updatedContext->getRecord() ?? $this->record,
            page: $updatedContext->getPage() ?? $this->page,
            site: $updatedContext->getSite() ?? $this->site,
        );
    }


    public function hasPackage(): bool
    {
        return $this->package !== null;
    }

    public function getPackage(): ?Package
    {
        return $this->package;
    }

    public function hasPage(): bool
    {
        return $this->page !== null;
    }

    public function getPage(): ?Page
    {
        return $this->page;
    }

    public function hasRecord(): bool
    {
        return $this->record !== null;
    }

    public function getRecord(): ?Record
    {
        return $this->record;
    }

    public function hasSite(): bool
    {
        return $this->site !== null;
    }

    public function getSite(): ?Site
    {
        return $this->site;
    }
}
