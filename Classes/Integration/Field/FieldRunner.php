<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Integration\ErrorMessage;
use Mabolek\Highlevel\Integration\Registry;
use Mabolek\Highlevel\Localization\LanguageServices;
use Mabolek\Highlevel\Localization\LocalizedException;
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
        private LanguageServices $languageServices,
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
            throw $this->createException($exception, $context);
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

            throw $this->createException($exception, $context);
        }
    }

    /**
     * With the message in the language of the user
     */
    private function createException(\Throwable $exception, Context $context): FieldException
    {
        return new FieldException(
            ErrorMessage::from($exception, $this->languageServices->get($context->getRequest())),
            1767267894,
            previous: $exception
        );
    }

    /**
     * @throws LocalizedException
     */
    private function getResult(Registry $registry, string $identifier, Context $context): string|File
    {
        $entry = $registry->get($identifier) ?? throw new LocalizedException(
            'Unknown integration.',
            1767267892
        );
        $extensions = $entry['fileExtensions'];

        if (!$this->fileResolver->hasExtension($context->getTable(), $context->getRecord(), $extensions)) {
            throw new LocalizedException(
                'This only works with these files: %s.',
                1767267893,
                [implode(', ', $extensions)]
            );
        }

        $value = $context instanceof FieldContext ? $context->getValue() : '';
        $arguments = $this->argumentResolver->resolve($entry['parameters'], $context, $value);
        $result = $registry->getValue($identifier)(...$arguments);

        return $result instanceof File ? $result : (string)$result;
    }
}
