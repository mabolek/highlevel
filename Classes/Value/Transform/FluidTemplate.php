<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Transform;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Data\TemplateVariables;
use Mabolek\Highlevel\Localization\LocalizedException;
use Mabolek\Highlevel\Value\ValueTransformer;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Core\View\ViewFactoryData;
use TYPO3\CMS\Core\View\ViewFactoryInterface;

/**
 * Renders a Fluid template with an array as its variables. Partials and layouts are in the "Partials" and "Layouts"
 * folders below Resources/Private of the same extension.
 */
#[YamlValue('FluidTemplate')]
final readonly class FluidTemplate implements ValueTransformer
{
    /**
     * @param string $template Such as "EXT:my_extension/Resources/Private/Templates/Event.fluid.html"
     */
    public function __construct(
        private ViewFactoryInterface $viewFactory,
        private string $template,
    ) {
    }

    public function __invoke(mixed $value, Context $context): string
    {
        $file = GeneralUtility::getFileAbsFileName($this->template);

        if ($file === '' || !is_file($file)) {
            throw new LocalizedException(
                'There is no template "%s".',
                1767267940,
                [$this->template]
            );
        }

        $folder = preg_match('#^EXT:[^/]+/Resources/Private/#', $this->template, $matches) === 1 ? $matches[0] : '';

        $view = $this->viewFactory->create(new ViewFactoryData(
            partialRootPaths: $folder === '' ? null : [$folder . 'Partials/'],
            layoutRootPaths: $folder === '' ? null : [$folder . 'Layouts/'],
            templatePathAndFilename: $file,
            request: $context->getRequest(),
        ));

        return trim($view->assignMultiple(TemplateVariables::create($value))->render());
    }
}
