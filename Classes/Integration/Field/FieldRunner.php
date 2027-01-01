<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Integration\ErrorMessage;
use Mabolek\Highlevel\Integration\Registry;
use Mabolek\Highlevel\Value\ArgumentResolver;
use Mabolek\Highlevel\Value\FileResolver;
use Mabolek\Highlevel\Value\Flow\StopQuietlyException;
use Mabolek\Highlevel\Value\Flow\StopWithErrorException;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Resource\File;

/**
 * Loads the value of an integration. Does not check permissions and does not change the record,
 * but the value can save a file.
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
     * @return string|File|null Nothing if the value stopped quietly
     * @throws FieldException
     */
    public function run(Registry $registry, string $identifier, Context $context): string|File|null
    {
        try {
            return $this->getResult($registry, $identifier, $context);
        } catch (StopQuietlyException) {
            return null;
        } catch (StopWithErrorException $exception) {
            throw new FieldException($exception->getMessage(), 1767267954, $exception);
        } catch (\Throwable $exception) {
            $this->logger->error(
                'Integration "{identifier}" failed for {table}:{uid}',
                [
                    'identifier' => $identifier,
                    'table' => $context->getTable(),
                    'uid' => $context->getRecord()['uid'] ?? 'new',
                    'exception' => $exception,
                ]
            );

            throw new FieldException(ErrorMessage::from($exception), 1767267894, $exception);
        }
    }

    /**
     * @throws \RuntimeException
     */
    private function getResult(Registry $registry, string $identifier, Context $context): string|File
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

        $value = $context instanceof FieldContext ? $context->getValue() : '';
        $arguments = $this->argumentResolver->resolve($entry['parameters'], $context, $value);
        $result = $registry->getValue($identifier)(...$arguments);

        return $result instanceof File ? $result : (string)$result;
    }
}
