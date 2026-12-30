<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Value\ArgumentResolver;
use Mabolek\Highlevel\Value\FileResolver;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Log\LoggerInterface;

/**
 * Loads the value of a field integration. Does not check permissions and does not change the record.
 */
final readonly class FieldRunner
{
    public function __construct(
        private ArgumentResolver $argumentResolver,
        private FileResolver $fileResolver,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @throws FieldException
     */
    public function run(FieldRegistry $registry, string $identifier, FieldContext $context): string
    {
        try {
            return $this->getText($registry, $identifier, $context);
        } catch (\Throwable $exception) {
            $this->logger->error(
                'Integration "{identifier}" failed for {table}:{uid}',
                [
                    'identifier' => $identifier,
                    'table' => $context->getTable(),
                    'uid' => $context->getUid(),
                    'exception' => $exception,
                ]
            );

            throw new FieldException($this->getMessage($exception), 1767267894, $exception);
        }
    }

    /**
     * @throws \RuntimeException
     */
    private function getText(FieldRegistry $registry, string $identifier, FieldContext $context): string
    {
        $entry = $registry->get($identifier) ?? throw new \RuntimeException(
            'Unknown integration.',
            1767267892
        );
        $extensions = $entry['fileExtensions'];

        if (!$this->fileResolver->hasExtension($context->getTable(), $context->getRecord(), $extensions)) {
            throw new \RuntimeException(
                'This only works with these files: ' . implode(', ', $extensions) . '.',
                1767267893
            );
        }

        $arguments = $this->argumentResolver->resolve($entry['parameters'], $context, $context->getValue());

        return (string)$registry->getValue($identifier)(...$arguments);
    }

    /**
     * Only messages that were written for people. Those of HTTP clients contain the address, which can include a key,
     * and errors in the code mean nothing to an editor.
     */
    private function getMessage(\Throwable $exception): string
    {
        return $exception instanceof \Error || $exception instanceof ClientExceptionInterface
            ? 'Something went wrong. The reason is in the TYPO3 log.'
            : $exception->getMessage();
    }
}
