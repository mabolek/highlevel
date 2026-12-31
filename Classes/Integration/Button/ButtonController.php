<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use Mabolek\Highlevel\Context\FieldContext;
use Mabolek\Highlevel\Integration\Field\FieldException;
use Mabolek\Highlevel\Integration\Field\FieldRunner;
use Mabolek\Highlevel\Integration\Field\RecordSaver;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Backend\Attribute\AsController;
use TYPO3\CMS\Backend\Utility\BackendUtility;
use TYPO3\CMS\Core\Http\JsonResponse;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Resource\Exception as ResourceException;
use TYPO3\CMS\Core\Resource\ResourceFactory;

/**
 * The browser first asks for the records and then uses the button for one after the other. This way, a folder with many
 * images cannot run into a time limit, and the editor sees the progress and can stop.
 */
#[AsController]
final readonly class ButtonController
{
    private const LABELS = 'LLL:EXT:highlevel/Resources/Private/Language/locallang.xlf:button.';
    private const LABEL_NAMES = [
        'all', 'cancel', 'changed', 'close', 'current', 'done', 'empty', 'failed', 'found', 'keep', 'nothing',
        'replace', 'start', 'stop', 'stopped', 'tooManyErrors', 'unchanged', 'withText',
    ];

    public function __construct(
        private ButtonRegistry $registry,
        private ButtonRecords $records,
        private FieldRunner $runner,
        private RecordSaver $saver,
        private ResourceFactory $resourceFactory,
    ) {
    }

    /**
     * Returns the records without using the button for them.
     */
    public function findRecords(ServerRequestInterface $request): ResponseInterface
    {
        $identifier = $this->getInput($request, 'identifier');
        $button = $this->registry->get($identifier);
        $table = $this->getInput($request, 'table');

        if ($button === null || !in_array($table, $button['tables'], true)) {
            return $this->error('Unknown button.', 404);
        }

        $records = [];

        try {
            foreach ($this->records->find($button, $table, $this->getInput($request, 'target')) as $record) {
                $records[] = [
                    'uid' => (int)$record['uid'],
                    'title' => $this->getTitle($table, $record),
                    'text' => $button['field'] === '' ? '' : (string)$record[$button['field']],
                ];
            }
        } catch (ResourceException $exception) {
            return $this->error($exception->getMessage(), 403);
        }

        return new JsonResponse([
            'label' => $this->getLanguageService()->sL($button['label']),
            'confirm' => $button['confirm'],
            'savesText' => $button['field'] !== '',
            'records' => $records,
            'labels' => array_combine(
                self::LABEL_NAMES,
                array_map(
                    fn(string $name): string => $this->getLanguageService()->sL(self::LABELS . $name),
                    self::LABEL_NAMES
                )
            ),
        ]);
    }

    /**
     * Uses the button for one record.
     */
    public function run(ServerRequestInterface $request): ResponseInterface
    {
        $identifier = $this->getInput($request, 'identifier');
        $button = $this->registry->get($identifier);
        $table = $this->getInput($request, 'table');

        if ($button === null || !in_array($table, $button['tables'], true)) {
            return $this->error('Unknown button.', 404);
        }

        $record = BackendUtility::getRecordWSOL($table, (int)$this->getInput($request, 'uid')) ?? [];

        if (!$this->records->isAvailable($button, $table, $record)) {
            return $this->error('Access denied.', 403);
        }

        $field = $button['field'];
        $oldText = $field === '' ? '' : (string)$record[$field];

        // Somebody else can add a text while the button is used for a long list.
        if ($oldText !== '' && $this->getInput($request, 'onlyEmpty') === '1') {
            return new JsonResponse(['isChanged' => false, 'text' => $oldText]);
        }

        try {
            $text = $this->runner->run(
                $this->registry,
                $identifier,
                new FieldContext($table, $field, (string)$record['uid'], $oldText, $record, $request)
            );
            $isChanged = $field !== '' && $text !== '' && $text !== $oldText;

            if ($isChanged) {
                $this->saver->save($table, $field, (int)$record['uid'], $text);
            }
        } catch (FieldException $exception) {
            return $this->error($exception->getMessage(), 500);
        }

        return new JsonResponse(['isChanged' => $isChanged, 'text' => $text]);
    }

    private function getTitle(string $table, array $record): string
    {
        return $table === 'sys_file_metadata'
            ? $this->resourceFactory->getFileObject((int)$record['file'])->getName()
            : strip_tags(BackendUtility::getRecordTitle($table, $record));
    }

    private function getInput(ServerRequestInterface $request, string $name): string
    {
        $value = ((array)$request->getParsedBody())[$name] ?? '';

        return is_scalar($value) ? (string)$value : '';
    }

    private function error(string $message, int $status): JsonResponse
    {
        return new JsonResponse(['message' => $message], $status);
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
