<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Localization;

use Psr\Http\Message\ServerRequestInterface;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;

final readonly class LanguageServices
{
    public function __construct(
        private LanguageServiceFactory $languageServiceFactory,
    ) {
    }

    /**
     * The language of the page on a website, and the one of the user in the backend
     */
    public function get(ServerRequestInterface $request): LanguageService
    {
        $language = $request->getAttribute('language');

        return $language instanceof SiteLanguage
            ? $this->languageServiceFactory->createFromSiteLanguage($language)
            : $GLOBALS['LANG'] ?? $this->languageServiceFactory->createFromUserPreferences($GLOBALS['BE_USER'] ?? null);
    }
}
