<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Flow;

use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\ValueResolver;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

/**
 * Ends everything, including the steps around it, and shows a message.
 */
#[YamlValue('StopWithError')]
final readonly class StopWithError implements ValueProvider
{
    /**
     * @param string|ValueProvider $message Can be a label that starts with "LLL:"
     */
    public function __construct(
        private LanguageServiceFactory $languageServiceFactory,
        private string|ValueProvider $message,
    ) {
    }

    public function resolve(Context $context): never
    {
        $message = ValueResolver::text($this->message, $context);

        throw new StopWithErrorException(
            str_starts_with($message, 'LLL:') ? $this->translate($message, $context) : $message
        );
    }

    private function translate(string $label, Context $context): string
    {
        $language = $context->getRequest()->getAttribute('language');

        $languageService = $language instanceof SiteLanguage
            ? $this->languageServiceFactory->createFromSiteLanguage($language)
            : $this->languageServiceFactory->createFromUserPreferences($GLOBALS['BE_USER'] ?? null);

        return $languageService->sL($label);
    }
}
