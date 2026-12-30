<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldInformation;

use Mabolek\Highlevel\Integration\Field\FieldRequestHandler;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;

#[AsController]
final readonly class FieldInformationController
{
    public function __construct(
        private FieldInformationRegistry $registry,
        private FieldRequestHandler $requestHandler,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        return $this->requestHandler->handle($request, $this->registry);
    }
}
