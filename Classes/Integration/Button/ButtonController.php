<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\Button;

use Mabolek\Highlevel\Integration\ErrorMessage;
use Mabolek\Highlevel\Integration\Field\FieldException;
use Mabolek\Highlevel\Integration\Field\FileRelations;
use Mabolek\Highlevel\Integration\InputFields;
use Mabolek\Highlevel\Localization\LocalizedException;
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
        private ButtonRunner $buttonRunner,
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
            return $this->error(new LocalizedException('Unknown button.', 1767267963), 404);
        }

        $records = [];
        $isFileField = FileRelations::isFileField($table, $button['field']);

        try {
            if ($button['kind'] === FolderButton::class) {
                $folder = $this->records->findFolder($this->getInput($request, 'target'));
                $records[] = [
                    'uid' => $folder->getCombinedIdentifier(),
                    'title' => $folder->getName(),
                    'text' => '',
                    'isFilled' => false,
                ];
            }

            foreach ($this->records->find($button, $table, $this->getInput($request, 'target')) as $record) {
                $value = $button['field'] === '' ? '' : (string)$record[$button['field']];
                $records[] = [
                    'uid' => (int)$record['uid'],
                    'title' => $this->getTitle($table, $record),
                    // The value of a field with files is their number.
                    'text' => $isFileField ? '' : $value,
                    'isFilled' => $isFileField ? (int)$value > 0 : $value !== '',
                ];
            }
        } catch (AccessDeniedException | ResourceException $exception) {
            return $this->error($exception, 403);
        }

        return new JsonResponse([
            'label' => $this->getLanguageService()->sL($button['label']),
            'confirm' => $button['confirm'],
            'savesText' => $button['field'] !== '',
            'fields' => InputFields::describe($button['fields']),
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
            return $this->error(new LocalizedException('Unknown button.', 1767267963), 404);
        }

        $uid = $this->getInput($request, 'uid');

        try {
            $input = InputFields::read(
                $button['fields'],
                (array)(((array)$request->getParsedBody())['input'] ?? [])
            );

            return new JsonResponse(
                $button['kind'] === FolderButton::class
                    ? $this->buttonRunner->runForFolder($identifier, $uid, $input, $request)
                    : $this->buttonRunner->runForRecord(
                        $identifier,
                        $table,
                        (int)$uid,
                        $input,
                        $request,
                        $this->getInput($request, 'onlyEmpty') === '1'
                    )
            );
        } catch (AccessDeniedException | ResourceException $exception) {
            return $this->error($exception, 403);
        } catch (FieldException $exception) {
            return $this->error($exception, 500);
        }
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

    private function error(\Throwable $exception, int $status): JsonResponse
    {
        return new JsonResponse(
            ['message' => ErrorMessage::from($exception, $this->getLanguageService())],
            $status
        );
    }

    private function getLanguageService(): LanguageService
    {
        return $GLOBALS['LANG'];
    }
}
