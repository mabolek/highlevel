<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Value\ArgumentResolver;
use Mabolek\Highlevel\Value\FileResolver;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Log\LoggerInterface;

/**
 * Gets the new text from a button. Does not check permissions and does not change the record.
 */
final readonly class FieldButtonRunner
{
    public function __construct(
        private FieldButtonRegistry $registry,
        private ArgumentResolver $argumentResolver,
        private FileResolver $fileResolver,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @throws FieldButtonException
     */
    public function run(string $identifier, FieldContext $context): string
    {
        try {
            return $this->getText($identifier, $context);
        } catch (\Throwable $exception) {
            $this->logger->error(
                'Field button "{button}" failed for {table}:{uid}',
                [
                    'button' => $identifier,
                    'table' => $context->getTable(),
                    'uid' => $context->getUid(),
                    'exception' => $exception,
                ]
            );

            throw new FieldButtonException($this->getMessage($exception), 1767267894, $exception);
        }
    }

    /**
     * @throws \RuntimeException
     */
    private function getText(string $identifier, FieldContext $context): string
    {
        $button = $this->registry->get($identifier) ?? throw new \RuntimeException('Unknown button.', 1767267892);
        $extensions = $button['fileExtensions'];

        if (!$this->fileResolver->hasExtension($context->getTable(), $context->getRecord(), $extensions)) {
            throw new \RuntimeException(
                'This button only works with these files: ' . implode(', ', $extensions) . '.',
                1767267893
            );
        }

        $arguments = $this->argumentResolver->resolve($button['parameters'], $context, $context->getValue());

        return $this->registry->getValue($identifier)(...$arguments);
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
