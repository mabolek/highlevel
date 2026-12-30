<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Context\FieldContext;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Type\Bitmask\Permission;

/**
 * Answers the requests of forms, after checking that the editor can change the field.
 */
final readonly class FieldRequestHandler
{
    public function __construct(
        private FieldRunner $runner,
    ) {
    }

    public function handle(ServerRequestInterface $request, FieldRegistry $registry): ResponseInterface
    {
        $context = $this->createContext($request);
        $identifier = (string)$this->getInput($request, 'identifier');

        if (!$registry->isInField($identifier, $context->getTable(), $context->getField())) {
            return $this->error('Unknown integration.', 404);
        }

        if (!$this->isAllowed($GLOBALS['BE_USER'], $context)) {
            return $this->error('Access denied.', 403);
        }

        try {
            return new JsonResponse(['value' => $this->runner->run($registry, $identifier, $context)]);
        } catch (FieldException $exception) {
            return $this->error($exception->getMessage(), 500);
        }
    }

    private function createContext(ServerRequestInterface $request): FieldContext
    {
        $table = (string)$this->getInput($request, 'table');
        $field = (string)$this->getInput($request, 'field');
        $uid = (string)$this->getInput($request, 'uid');
        $isSaved = isset($GLOBALS['TCA'][$table]) && (int)$uid > 0;
        $record = $isSaved ? BackendUtility::getRecordWSOL($table, (int)$uid) ?? [] : [];

        // Forms do not send the text of fields that cannot be changed.
        $value = $this->getInput($request, 'value') ?? (string)($record[$field] ?? '');

        return new FieldContext($table, $field, $uid, $value, $record, $request);
    }

    private function getInput(ServerRequestInterface $request, string $name): ?string
    {
        $value = ((array)$request->getParsedBody())[$name] ?? null;

        return is_scalar($value) ? (string)$value : null;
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

    private function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['message' => $message], $status);
    }
}
