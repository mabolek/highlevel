<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Field;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Integration\FieldButton\FieldButtonRegistry;
use Mabolek\Highlevel\Integration\InputFields;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Resource\File;

/**
 * Answers the requests of forms, after checking that the editor can change the field.
 */
final readonly class FieldRequestHandler
{
    private const NOTHING_TO_DO = 'LLL:EXT:highlevel/Resources/Private/Language/locallang.xlf:button.nothing';

    public function __construct(
        private FieldRunner $runner,
        private RecordAccess $access,
        private FileRelations $fileRelations,
    ) {
    }

    public function handle(ServerRequestInterface $request, FieldRegistry $registry): ResponseInterface
    {
        $identifier = (string)$this->getInput($request, 'identifier');
        $fields = $registry->get($identifier)['fields'] ?? [];

        try {
            $context = $this->createContext($request, $fields);
        } catch (FieldException $exception) {
            return $this->error($exception->getMessage(), 500);
        }

        if (!$registry->isInField($identifier, $context->getTable(), $context->getField())) {
            return $this->error('Unknown integration.', 404);
        }

        if (!$this->access->isAllowed($context->getTable(), $context->getField(), $context->getRecord())) {
            return $this->error('Access denied.', 403);
        }

        try {
            $result = $this->runner->run($registry, $identifier, $context);

            if ($result === null) {
                return new JsonResponse([
                    'isStopped' => true,
                    'message' => $GLOBALS['LANG']->sL(self::NOTHING_TO_DO),
                ]);
            }

            // Information is shown next to the field and has nothing to do with its type.
            if ($registry instanceof FieldButtonRegistry) {
                $this->fileRelations->check(
                    $GLOBALS['TCA'][$context->getTable()]['columns'][$context->getField()]['config'],
                    $result
                );
            }

            return new JsonResponse($result instanceof File ? ['file' => $result->getUid()] : ['value' => $result]);
        } catch (FieldException $exception) {
            return $this->error($exception->getMessage(), 500);
        }
    }

    /**
     * @throws FieldException
     */
    private function createContext(ServerRequestInterface $request, array $fields): FieldContext
    {
        $table = (string)$this->getInput($request, 'table');
        $field = (string)$this->getInput($request, 'field');
        $uid = (string)$this->getInput($request, 'uid');
        $isSaved = isset($GLOBALS['TCA'][$table]) && (int)$uid > 0;
        $record = $isSaved ? BackendUtility::getRecordWSOL($table, (int)$uid) ?? [] : [];

        // Forms do not send the text of fields that cannot be changed.
        $value = $this->getInput($request, 'value') ?? (string)($record[$field] ?? '');

        $input = InputFields::read($fields, (array)(((array)$request->getParsedBody())['input'] ?? []));

        return new FieldContext($table, $field, $uid, $value, $record, $request, input: $input);
    }

    private function getInput(ServerRequestInterface $request, string $name): ?string
    {
        $value = ((array)$request->getParsedBody())[$name] ?? null;

        return is_scalar($value) ? (string)$value : null;
    }

    private function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['message' => $message], $status);
    }
}
