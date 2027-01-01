<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Integration\DashboardWidget;

use Mabolek\Highlevel\Context\DashboardWidgetContext;
use Mabolek\Highlevel\Integration\ErrorMessage;
use Mabolek\Highlevel\Integration\InputFields;
use Mabolek\Highlevel\Value\Flow\StopQuietlyException;
use Mabolek\Highlevel\Value\Flow\StopWithErrorException;
use Mabolek\Highlevel\Value\ValueProvider;
use Psr\Log\LoggerInterface;
use TYPO3\CMS\Core\Settings\SettingDefinition;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetConfigurationInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetContext;
use TYPO3\CMS\Dashboard\Widgets\WidgetRendererInterface;
use TYPO3\CMS\Dashboard\Widgets\WidgetResult;

/**
 * One widget. The dashboard loads each of them in its own request, so a slow service only delays its own widget.
 */
final readonly class DashboardWidgetRenderer implements WidgetRendererInterface
{
    /** Longer texts are not shown in large letters. */
    private const MAXIMUM_LENGTH_OF_NUMBER = 20;
    private const SETTING_TYPES = ['check' => 'bool', 'input' => 'string', 'number' => 'int', 'select' => 'string'];

    public function __construct(
        private WidgetConfigurationInterface $configuration,
        private array $widget,
        private ValueProvider $value,
        private ViewFactoryInterface $viewFactory,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * @return list<SettingDefinition>
     */
    public function getSettingsDefinitions(): array
    {
        $definitions = [];

        foreach ($this->widget['fields'] as $name => $field) {
            $definitions[] = new SettingDefinition(
                key: $name,
                type: self::SETTING_TYPES[$field['type']],
                default: InputFields::getDefault($field),
                label: $field['label'],
                description: $field['description'] ?? '',
                enum: InputFields::getOptions($field),
            );
        }

        return $definitions;
    }

    public function renderWidget(WidgetContext $context): WidgetResult
    {
        $input = [];

        foreach (array_keys($this->widget['fields']) as $name) {
            $input[$name] = $context->settings->get($name);
        }

        try {
            $value = $this->value->resolve(new DashboardWidgetContext($context->request, $input));
            $content = $this->widget['template'] === ''
                ? $this->render($context, 'Default', $this->prepare($value))
                : $this->render($context, $this->widget['template'], ['value' => $value, 'input' => $input]);
        } catch (StopQuietlyException) {
            $content = $this->render($context, 'Default', []);
        } catch (StopWithErrorException $exception) {
            $content = $this->render($context, 'Default', ['error' => $exception->getMessage()]);
        } catch (\Throwable $exception) {
            $this->logger->error('Dashboard widget "{widget}" failed', [
                'widget' => $this->configuration->getIdentifier(),
                'exception' => $exception,
            ]);

            $content = $this->render($context, 'Default', ['error' => ErrorMessage::from($exception)]);
        }

        return new WidgetResult(content: $content, refreshable: true);
    }

    private function render(WidgetContext $context, string $template, array $variables): string
    {
        $dashboard = 'EXT:dashboard/Resources/Private/';
        $own = 'EXT:highlevel/Resources/Private/DashboardWidgets/';
        $extension = 'EXT:' . $this->widget['extension'] . '/Resources/Private/DashboardWidgets/';

        return $this->viewFactory->create(new ViewFactoryData(
            // Otherwise, an extension with its own "Default" template would change how errors look.
            templateRootPaths: $template === 'Default' ? [$own] : [$extension],
            partialRootPaths: [$dashboard . 'Partials/', $extension . 'Partials/'],
            layoutRootPaths: [$dashboard . 'Layouts/', $extension . 'Layouts/'],
            request: $context->request,
        ))->assignMultiple($variables)->render($template);
    }

    /**
     * @return array<string, mixed> Variables for the default template
     * @throws \RuntimeException
     */
    private function prepare(mixed $value): array
    {
        if (is_array($value)) {
            return ['items' => array_map($this->prepareItem(...), array_values($value))];
        }

        $text = (string)$value;

        return [
            'text' => $text,
            'isNumber' => $text !== '' && mb_strlen($text) <= self::MAXIMUM_LENGTH_OF_NUMBER,
        ];
    }

    /**
     * @return array{title: string, link: string}
     * @throws \RuntimeException
     */
    private function prepareItem(mixed $item): array
    {
        $key = $this->widget['itemTitle'];
        $title = is_array($item) ? $item[$key] ?? null : $item;

        if (!is_scalar($title)) {
            throw new \RuntimeException(
                $key === ''
                    ? 'The items of the list are no texts. Use "itemTitle" to say where the title is, or a template.'
                    : 'An item of the list has no text called "' . $key . '".',
                1767267906
            );
        }

        $link = is_array($item) ? $item[$this->widget['itemLink']] ?? '' : '';

        return [
            'title' => (string)$title,
            // The address comes from a service and could start with "javascript:".
            'link' => is_string($link) && preg_match('#^https?://#i', $link) === 1 ? $link : '',
        ];
    }
}
