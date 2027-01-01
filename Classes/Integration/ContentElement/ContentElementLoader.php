<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\ContentElement;

use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Data\NestedArray;
use Mabolek\Highlevel\Http\HttpStatusException;
use Mabolek\Highlevel\Integration\ErrorMessage;
use Mabolek\Highlevel\Localization\Label;
use Mabolek\Highlevel\Localization\LanguageServices;
use Mabolek\Highlevel\Value\Flow\StopQuietlyException;
use Mabolek\Highlevel\Value\Flow\StopWithErrorException;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\PageTitle\RecordTitleProvider;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Controller\ErrorController;

/**
 * Loads the value of a content element and prepares the variables for its template.
 */
final readonly class ContentElementLoader
{
    private const ERROR_CACHE_LIFETIME = 60;

    public function __construct(
        private LanguageServices $languageServices,
        private ContentElementRegistry $registry,
        private FlexFormTools $flexFormTools,
        private RecordTitleProvider $titleProvider,
        private ErrorController $errorController,
        private LoggerInterface $logger,
    ) {
    }

    public function getItemId(string $contentType, ServerRequestInterface $request): string
    {
        if ($this->registry->get($contentType)['singleView'] === []) {
            return '';
        }

        $routing = $request->getAttribute('routing');
        $itemId = $routing instanceof PageArguments ? $routing->getArguments()['highlevel'][$contentType] ?? '' : '';

        return is_string($itemId) ? $itemId : '';
    }

    /**
     * @return array<string, mixed>|null Template variables, or nothing if the value stopped quietly
     * @throws PropagateResponseException If the item or the page of the list does not exist
     */
    public function load(
        string $contentType,
        string $itemId,
        ServerRequestInterface $request,
        ContentObjectRenderer $contentObjectRenderer,
    ): ?array {
        $element = $this->registry->get($contentType);
        $languageService = $this->languageServices->get($request);
        $input = $this->getInput(
            $element,
            (string)($contentObjectRenderer->data['pi_flexform'] ?? ''),
            $languageService
        );
        $cacheLifetime = $element['cacheLifetime'];
        $variables = ['input' => $input, 'error' => false, 'errorMessage' => ''];

        try {
            $context = new ContentElementContext(
                'tt_content',
                $contentObjectRenderer->data,
                $request,
                $input,
                $itemId,
                $itemId === '' ? $this->getPageNumber($element, $contentObjectRenderer, $request) : 1,
                $this->getItemsPerPage($element, $input),
            );

            if ($itemId !== '') {
                $variables['listUri'] = $contentObjectRenderer->createUrl(['parameter' => 'current']);
                $variables['item'] = $this->loadItem($contentType, $element, $context);
                $this->setTitle($variables['item'][$element['singleView']['title']] ?? '');
            } elseif ($element['isList']) {
                $variables = [
                    ...$variables,
                    ...$this->loadList($contentType, $element, $context, $contentObjectRenderer),
                ];
            } else {
                $variables['item'] = $this->loadArray($contentType, $context);
            }
        } catch (ItemNotFoundException $exception) {
            throw new PropagateResponseException(
                $this->errorController->pageNotFoundAction($request, $exception->translate($languageService)),
                1767267840
            );
        } catch (StopQuietlyException) {
            $variables = null;
        } catch (\Throwable $exception) {
            $variables['error'] = true;
            $variables['errorMessage'] = $this->getErrorMessage($contentType, $exception, $languageService);
            $cacheLifetime = min($cacheLifetime, self::ERROR_CACHE_LIFETIME);
        }

        $request->getAttribute('frontend.cache.collector')?->restrictMaximumLifetime($cacheLifetime);

        return $variables;
    }

    private function setTitle(mixed $title): void
    {
        if (is_scalar($title) && (string)$title !== '') {
            $this->titleProvider->setTitle((string)$title);
        }
    }

    /**
     * Visitors only get to see messages that were written for them. All others are in the log.
     */
    private function getErrorMessage(
        string $contentType,
        \Throwable $exception,
        LanguageService $languageService,
    ): string {
        if ($exception instanceof StopWithErrorException) {
            return ErrorMessage::from($exception, $languageService);
        }

        $this->logger->error('Content element "{element}" could not load its data', [
            'element' => $contentType,
            'exception' => $exception,
        ]);

        return '';
    }

    private function getInput(array $element, string $flexForm, LanguageService $languageService): array
    {
        $values = $flexForm === '' ? [] : $this->flexFormTools->convertFlexFormContentToArray($flexForm);
        $defaults = array_map(
            static fn(array $field): mixed => Label::isLabel($field['default'] ?? '')
                ? $languageService->sL($field['default'])
                : $field['default'] ?? '',
            $element['fields']
        );

        return [...$defaults, ...$values];
    }

    private function loadArray(string $contentType, ContentElementContext $context): array
    {
        $value = $this->registry->getValue($contentType)->resolve($context);

        if (!is_array($value)) {
            throw new \UnexpectedValueException(
                'The value must be an array, but it is ' . get_debug_type($value) . '.',
                1767267841
            );
        }

        return $value;
    }

    private function getPageNumber(
        array $element,
        ContentObjectRenderer $contentObjectRenderer,
        ServerRequestInterface $request,
    ): int {
        $routing = $request->getAttribute('routing');

        if ($element['pagination'] === [] || !$routing instanceof PageArguments) {
            return 1;
        }

        $page = $routing->getArguments()['highlevel']['page'][$contentObjectRenderer->data['uid']] ?? '1';

        if (!is_scalar($page) || preg_match('/^[1-9]\d{0,8}$/', (string)$page) !== 1) {
            throw new ItemNotFoundException('Page not found.', 1767267864);
        }

        return (int)$page;
    }

    private function getItemsPerPage(array $element, array $input): int
    {
        if ($element['pagination'] === []) {
            return 0;
        }

        $field = $element['pagination']['itemsPerPageField'];

        return $field === '' ? $element['pagination']['itemsPerPage'] : max(1, (int)$input[$field]);
    }

    /**
     * @return array{items: array, pagination?: array}
     * @throws ItemNotFoundException
     */
    private function loadList(
        string $contentType,
        array $element,
        ContentElementContext $context,
        ContentObjectRenderer $contentObjectRenderer,
    ): array {
        $data = $this->loadArray($contentType, $context);
        $items = $this->getItems($element, $data);
        $variables = [];

        if ($element['pagination'] !== []) {
            $pageNumber = $context->getPageNumber();
            $itemsPerPage = $context->getItemsPerPage();
            $total = $this->getTotal($element, $data, $items);

            if ($pageNumber > PageList::getLastPage($itemsPerPage, $total)) {
                throw new ItemNotFoundException('Page not found.', 1767267865);
            }

            if ($element['pagination']['total'] === '') {
                $items = array_slice($items, ($pageNumber - 1) * $itemsPerPage, $itemsPerPage);
            }

            $uid = $contentObjectRenderer->data['uid'];
            $variables['pagination'] = PageList::create(
                $pageNumber,
                $itemsPerPage,
                $total,
                static fn(int $page): string => $contentObjectRenderer->createUrl([
                    'parameter' => 'current',
                    'additionalParams' => $page === 1
                        ? ''
                        : '&' . http_build_query(['highlevel' => ['page' => [$uid => $page]]]),
                ])
            );
        }

        $variables['items'] = $element['singleView'] === []
            ? $items
            : $this->addSingleViewUris($contentType, $element, $context, $contentObjectRenderer, $items);

        return $variables;
    }

    private function getItems(array $element, array $data): array
    {
        $path = $element['pagination']['items'] ?? '';
        $items = $path === '' ? $data : (new NestedArray($data))->get($path);

        if (!is_array($items) || !array_is_list($items)) {
            throw new \UnexpectedValueException('The value must be a list. Is "responsePath" missing?', 1767267842);
        }

        return $items;
    }

    private function getTotal(array $element, array $data, array $items): int
    {
        $path = $element['pagination']['total'];

        if ($path === '') {
            return count($items);
        }

        $total = (new NestedArray($data))->get($path);

        if (!is_numeric($total)) {
            throw new \UnexpectedValueException('The total at "' . $path . '" is not a number.', 1767267866);
        }

        return (int)$total;
    }

    private function addSingleViewUris(
        string $contentType,
        array $element,
        ContentElementContext $context,
        ContentObjectRenderer $contentObjectRenderer,
        array $items,
    ): array {
        $singleViewPage = (int)($context->getInput()['singleViewPage'] ?? 0);

        foreach ($items as $index => $item) {
            $id = $item[$element['singleView']['identifier']] ?? throw new \UnexpectedValueException(
                'Item ' . $index . ' has no "' . $element['singleView']['identifier'] . '".',
                1767267843
            );

            $items[$index]['_singleViewUri'] = $contentObjectRenderer->createUrl([
                'parameter' => $singleViewPage > 0 ? (string)$singleViewPage : 'current',
                'additionalParams' => '&' . http_build_query(['highlevel' => [$contentType => (string)$id]]),
            ]);
        }

        return $items;
    }

    private function loadItem(string $contentType, array $element, ContentElementContext $context): array
    {
        if ($element['singleView']['value'] !== '') {
            try {
                $item = $this->registry->getSingleViewValue($contentType)->resolve($context);
            } catch (HttpStatusException $exception) {
                if (in_array($exception->getCode(), [404, 410], true)) {
                    throw new ItemNotFoundException('Item not found.', 1767267844, previous: $exception);
                }

                throw $exception;
            }

            if (is_array($item) && $item !== []) {
                return $item;
            }

            throw new ItemNotFoundException('Item not found.', 1767267845);
        }

        foreach ($this->getItems($element, $this->loadArray($contentType, $context)) as $item) {
            if ((string)($item[$element['singleView']['identifier']] ?? '') === $context->getItemId()) {
                return $item;
            }
        }

        throw new ItemNotFoundException('Item not found.', 1767267846);
    }
}
