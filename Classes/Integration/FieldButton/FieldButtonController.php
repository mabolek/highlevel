<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\FieldButton;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Value\ArgumentResolver;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Type\Bitmask\Permission;

#[AsController]
final readonly class FieldButtonController
{
    public function __construct(
        private FieldButtonRegistry $registry,
        private ArgumentResolver $argumentResolver,
        private LoggerInterface $logger,
    ) {
    }

    public function __invoke(ServerRequestInterface $request): ResponseInterface
    {
        $context = $this->createContext($request);
        $identifier = $this->getInput($request, 'button');
        $button = $this->registry->get($identifier);
        $configuration = $GLOBALS['TCA'][$context->getTable()]['columns'][$context->getField()]['config'] ?? [];

        if ($button === null || !isset($configuration['fieldControl'][$identifier])) {
            return $this->error('Unknown button.', 404);
        }

        if (!$this->isAllowed($GLOBALS['BE_USER'], $context)) {
            return $this->error('Access denied.', 403);
        }

        try {
            $arguments = $this->argumentResolver->resolve($button['parameters'], $context, $context->getValue());

            return new JsonResponse(['value' => $this->registry->getValue($identifier)(...$arguments)]);
        } catch (\Throwable $exception) {
            $this->logger->error(
                'Field button "{button}" failed',
                ['button' => $identifier, 'exception' => $exception]
            );

            return $this->error($this->getMessage($exception), 500);
        }
    }

    private function createContext(ServerRequestInterface $request): FieldContext
    {
        $table = $this->getInput($request, 'table');
        $uid = $this->getInput($request, 'uid');
        $isSaved = isset($GLOBALS['TCA'][$table]) && (int)$uid > 0;

        return new FieldContext(
            $table,
            $this->getInput($request, 'field'),
            $uid,
            $this->getInput($request, 'value'),
            $isSaved ? BackendUtility::getRecordWSOL($table, (int)$uid) ?? [] : [],
            $request
        );
    }

    private function getInput(ServerRequestInterface $request, string $name): string
    {
        $value = ((array)$request->getParsedBody())[$name] ?? '';

        return is_scalar($value) ? (string)$value : '';
    }

    private function isAllowed(BackendUserAuthentication $user, FieldContext $context): bool
    {
        if (!$user->check('tables_modify', $context->getTable())) {
            return false;
        }

        if (
            (bool)($GLOBALS['TCA'][$context->getTable()]['columns'][$context->getField()]['exclude'] ?? false)
            && !$user->check('non_exclude_fields', $context->getTable() . ':' . $context->getField())
        ) {
            return false;
        }

        $pid = (int)($context->getRecord()['pid'] ?? 0);

        return $pid === 0
            || BackendUtility::readPageAccess($pid, $user->getPagePermsClause(Permission::CONTENT_EDIT)) !== false;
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

    private function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['message' => $message], $status);
    }
}
