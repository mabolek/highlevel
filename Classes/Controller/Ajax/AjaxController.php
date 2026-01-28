<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Controller\Ajax;

use Mabolek\Highlevel\Instruction\Implementation\AbstractImplementation;
use Mabolek\Highlevel\Instruction\Implementation\Facet\AjaxControllerFacet;
use Mabolek\Highlevel\Instruction\IncompatibleInstructionException;
use Mabolek\Highlevel\Instruction\InstructionRegistry;
use Mabolek\Highlevel\Instruction\UnknownInstructionException;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Core\Core\Environment;
use TYPO3\CMS\Core\Http\JsonResponse;

#[AsController]
class AjaxController
{
    public function __construct(
        private readonly LoggerInterface $logger,
    ) {}

    public function __invoke(ServerRequestInterface $request): JsonResponse
    {
        if (preg_match('#\/([a-z0-9_]+)$#', $request->getUri()->getPath(), $matches) === false) {
            return $this->generateAndLogErrorResponse(
                'Invalid request URI format "' . $request->getUri()->getPath() . '".',
                $request,
                null,
                null,
                400
            );
        }

        $instruction = $this->getInstruction($matches[1]);

        try {
            $jsonData = (array)json_decode($request->getBody()->getContents(), true, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException $e) {
            return $this->generateAndLogErrorResponse(
                'Invalid JSON received.',
                $request,
                $instruction,
                $e,
                400
            );
        }

        try {
            $jsonResponseData = $instruction->ajaxControllerFacet($jsonData);
        } catch (\Exception|\Error $e) {
            if (Environment::getContext()->isDevelopment()) {
                throw $e;
            }

            return $this->generateAndLogErrorResponse(
                $e->getMessage() . ' (' . $e::class . ')',
                $request,
                $instruction,
                $e,
                500
            );
        }

        $this->logger->debug(
            'Response from instruction',
            [
                'request' => $request,
                'instruction' => $instruction,
                'response' => $jsonResponseData,
            ]
        );

        return new JsonResponse([
            'success' => true,
            'data' => $jsonResponseData,
        ]);
    }

    /**
     * @param string $message
     * @param ServerRequestInterface $request
     * @param int $httpStatusCode
     * @param AbstractImplementation|null $instruction
     * @param \Exception|\Error|null $exception
     * @return JsonResponse
     */
    protected function generateAndLogErrorResponse(
        string $message,
        ServerRequestInterface $request,
        ?AbstractImplementation $instruction,
        \Exception|\Error|null $exception,
        int $httpStatusCode,
    ): JsonResponse {
        $this->logger->error(
            $message,
            [
                'request' => $request,
                'instruction' => $instruction,
                'exception' => $exception,
            ]
        );

        return new JsonResponse(
            [
                'success' => false,
                'message' => $message,
            ],
            $httpStatusCode
        );
    }

    /**
     * @param string $assumedIdentifier
     * @return AbstractImplementation&AjaxControllerFacet
     */
    protected function getInstruction(string $assumedIdentifier): AbstractImplementation&AjaxControllerFacet
    {
        $instructionRegistry = new InstructionRegistry();

        if (!$instructionRegistry->hasInstruction($assumedIdentifier)) {
            throw new UnknownInstructionException(
                'No instruction with identifier "' . $assumedIdentifier . '" found.',
                1769095421028
            );
        }

        $instruction = $instructionRegistry->getInstruction($assumedIdentifier);

        if (!($instruction instanceof AjaxControllerFacet)) {
            throw new IncompatibleInstructionException(
                'Instruction with identifier "' . $assumedIdentifier . '" does not implement ' . AjaxControllerFacet::class . '.',
                1769095361692
            );
        }

        return $instruction;
    }
}
