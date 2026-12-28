<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Element;

use Mabolek\Highlevel\Context\ElementContext;
use Mabolek\Highlevel\Http\HttpStatusException;
use Mabolek\Highlevel\Http\JsonResult;
use Mabolek\Highlevel\Registry\ContentElementRegistry;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Configuration\FlexForm\FlexFormTools;
use TYPO3\CMS\Core\Http\PropagateResponseException;
use TYPO3\CMS\Core\PageTitle\RecordTitleProvider;
use TYPO3\CMS\Core\Routing\PageArguments;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\Controller\ErrorController;

/**
 * Fetches the data of a content element and prepares the variables for its template.
 */
final readonly class ElementLoader
{
    private const ERROR_CACHE_LIFETIME = 60;

    public function __construct(
        private ContentElementRegistry $registry,
        private FlexFormTools $flexFormTools,
        private RecordTitleProvider $titleProvider,
        private ErrorController $errorController,
        private LoggerInterface $logger,
    ) {
    }

    public function getItemId(string $contentType, ServerRequestInterface $request): string
    {
        if ($this->registry->get($contentType)['detail'] === []) {
            return '';
        }

        $routing = $request->getAttribute('routing');
        $itemId = $routing instanceof PageArguments ? $routing->getArguments()['highlevel'][$contentType] ?? '' : '';

        return is_string($itemId) ? $itemId : '';
    }

    /**
     * @return array<string, mixed> Template variables
     * @throws PropagateResponseException If the item or the page of the list does not exist
     */
    public function load(
        string $contentType,
        string $itemId,
        ServerRequestInterface $request,
        ContentObjectRenderer $contentObjectRenderer,
    ): array {
        $element = $this->registry->get($contentType);
        $input = $this->getInput($element, (string)($contentObjectRenderer->data['pi_flexform'] ?? ''));
        $cacheLifetime = $element['cacheLifetime'];
        $variables = ['input' => $input, 'error' => false];

        try {
            $context = new ElementContext(
                'tt_content',
                $contentObjectRenderer->data,
                $request,
                $input,
                $itemId,
                $itemId === '' ? $this->getPage($element, $contentObjectRenderer, $request) : 1,
                $this->getItemsPerPage($element, $input),
            );

            if ($itemId !== '') {
                $variables['listUri'] = $contentObjectRenderer->createUrl(['parameter' => 'current']);
                $variables['item'] = $this->loadItem($contentType, $element, $context);
                $title = $variables['item'][$element['detail']['title']] ?? '';

                if (is_scalar($title) && (string)$title !== '') {
                    $this->titleProvider->setTitle((string)$title);
                }
            } elseif ($element['list']) {
                $variables = [
                    ...$variables,
                    ...$this->loadList($contentType, $element, $context, $contentObjectRenderer),
                ];
            } else {
                $variables['item'] = $this->loadData($contentType, $context);
            }
        } catch (ItemNotFoundException $exception) {
            throw new PropagateResponseException(
                $this->errorController->pageNotFoundAction($request, $exception->getMessage()),
                1767267840
            );
        } catch (\Throwable $exception) {
            $this->logger->error('Content element "{element}" could not load its data', [
                'element' => $contentType,
                'exception' => $exception,
            ]);

            $variables['error'] = true;
            $cacheLifetime = min($cacheLifetime, self::ERROR_CACHE_LIFETIME);
        }

        $request->getAttribute('frontend.cache.collector')?->restrictMaximumLifetime($cacheLifetime);

        return $variables;
    }

    private function getInput(array $element, string $flexForm): array
    {
        $values = $flexForm === '' ? [] : $this->flexFormTools->convertFlexFormContentToArray($flexForm);
        $defaults = array_map(static fn(array $field): mixed => $field['default'] ?? '', $element['fields']);

        return [...$defaults, ...$values];
    }

    private function loadData(string $contentType, ElementContext $context): array
    {
        $data = $this->registry->data($contentType)->resolve($context);

        if (!is_array($data)) {
            throw new \UnexpectedValueException(
                'The data must be an array, but it is ' . get_debug_type($data) . '.',
                1767267841
            );
        }

        return $data;
    }

    private function getPage(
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
        ElementContext $context,
        ContentObjectRenderer $contentObjectRenderer,
    ): array {
        $data = $this->loadData($contentType, $context);
        $items = $this->getItems($element, $data);
        $variables = [];

        if ($element['pagination'] !== []) {
            $total = $this->getTotal($element, $data, $items);

            if ($context->page > PageList::getLastPage($context->itemsPerPage, $total)) {
                throw new ItemNotFoundException('Page not found.', 1767267865);
            }

            if ($element['pagination']['total'] === '') {
                $items = array_slice($items, ($context->page - 1) * $context->itemsPerPage, $context->itemsPerPage);
            }

            $uid = $contentObjectRenderer->data['uid'];
            $variables['pagination'] = PageList::create(
                $context->page,
                $context->itemsPerPage,
                $total,
                static fn(int $page): string => $contentObjectRenderer->createUrl([
                    'parameter' => 'current',
                    'additionalParams' => $page === 1
                        ? ''
                        : '&' . http_build_query(['highlevel' => ['page' => [$uid => $page]]]),
                ])
            );
        }

        $variables['items'] = $element['detail'] === []
            ? $items
            : $this->addDetailUris($contentType, $element, $context, $contentObjectRenderer, $items);

        return $variables;
    }

    private function getItems(array $element, array $data): array
    {
        $path = $element['pagination']['items'] ?? '';
        $items = $path === '' ? $data : (new JsonResult($data))->get($path);

        if (!is_array($items) || !array_is_list($items)) {
            throw new \UnexpectedValueException('The data must be a list. Is "responsePath" missing?', 1767267842);
        }

        return $items;
    }

    private function getTotal(array $element, array $data, array $items): int
    {
        $path = $element['pagination']['total'];

        if ($path === '') {
            return count($items);
        }

        $total = (new JsonResult($data))->get($path);

        if (!is_numeric($total)) {
            throw new \UnexpectedValueException('The total at "' . $path . '" is not a number.', 1767267866);
        }

        return (int)$total;
    }

    private function addDetailUris(
        string $contentType,
        array $element,
        ElementContext $context,
        ContentObjectRenderer $contentObjectRenderer,
        array $items,
    ): array {
        $detailPage = (int)($context->input['detailPage'] ?? 0);

        foreach ($items as $index => $item) {
            $id = $item[$element['detail']['identifier']] ?? throw new \UnexpectedValueException(
                'Item ' . $index . ' has no "' . $element['detail']['identifier'] . '".',
                1767267843
            );

            $items[$index]['_detailUri'] = $contentObjectRenderer->createUrl([
                'parameter' => $detailPage > 0 ? (string)$detailPage : 'current',
                'additionalParams' => '&' . http_build_query(['highlevel' => [$contentType => (string)$id]]),
            ]);
        }

        return $items;
    }

    private function loadItem(string $contentType, array $element, ElementContext $context): array
    {
        if ($element['detail']['data'] !== '') {
            try {
                $item = $this->registry->detailData($contentType)->resolve($context);
            } catch (HttpStatusException $exception) {
                if (in_array($exception->getCode(), [404, 410], true)) {
                    throw new ItemNotFoundException('Item not found.', 1767267844, $exception);
                }

                throw $exception;
            }

            if (is_array($item) && $item !== []) {
                return $item;
            }

            throw new ItemNotFoundException('Item not found.', 1767267845);
        }

        foreach ($this->getItems($element, $this->loadData($contentType, $context)) as $item) {
            if ((string)($item[$element['detail']['identifier']] ?? '') === $context->itemId) {
                return $item;
            }
        }

        throw new ItemNotFoundException('Item not found.', 1767267846);
    }
}
