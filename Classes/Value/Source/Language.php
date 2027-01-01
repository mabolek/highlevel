<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Value\Source;

use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\ContentElementContext;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Context\DashboardWidgetContext;
use Mabolek\Highlevel\Context\FolderContext;
use Mabolek\Highlevel\Localization\LocalizedException;
use Mabolek\Highlevel\Value\ValueProvider;
use Mabolek\Highlevel\Value\YamlValue;
use TYPO3\CMS\Core\Localization\Locale;
use TYPO3\CMS\Core\Site\Entity\SiteLanguage;
use TYPO3\CMS\Core\Site\SiteFinder;

/**
 * The language of the page in a content element, and the language of the record in a form. It comes from the site
 * configuration. In a dashboard widget and for a folder, it is the language of the backend user.
 */
#[YamlValue('Language')]
final readonly class Language implements ValueProvider, CacheKeyPart
{
    /**
     * @param bool $withRegion "en-US" instead of "en", if the site configuration has a region
     */
    public function __construct(
        private SiteFinder $siteFinder,
        private bool $withRegion = false,
    ) {
    }

    /**
     * @throws LocalizedException
     */
    public function resolve(Context $context): string
    {
        $locale = match (true) {
            $context instanceof ContentElementContext => $this->getLocaleOfPage($context),
            $context instanceof DashboardWidgetContext,
            $context instanceof FolderContext => $GLOBALS['LANG']->getLocale() ?? new Locale(),
            default => $this->getLocaleOfRecord($context),
        };

        return $this->withRegion ? $locale->getName() : $locale->getLanguageCode();
    }

    public function getCacheKeyPart(Context $context): string
    {
        return $this->resolve($context);
    }

    private function getLocaleOfPage(ContentElementContext $context): Locale
    {
        $language = $context->getRequest()->getAttribute('language');

        if (!$language instanceof SiteLanguage) {
            throw new LocalizedException('The page has no language.', 1767267879);
        }

        return $language->getLocale();
    }

    private function getLocaleOfRecord(Context $context): Locale
    {
        if ($context->getRecord() === []) {
            throw new LocalizedException('Save the record first.', 1767267880);
        }

        // "All languages" is -1. Its texts are written in the default language.
        $languageId = max(0, (int)$this->getControlField($context, 'languageField'));
        $pageId = (int)$context->getRecord()['pid'];

        if ($context->getTable() === 'pages') {
            $originalId = (int)$this->getControlField($context, 'transOrigPointerField');
            $pageId = $originalId > 0 ? $originalId : (int)$context->getRecord()['uid'];
        }

        return $pageId > 0
            ? $this->siteFinder->getSiteByPageId($pageId)->getLanguageById($languageId)->getLocale()
            : $this->getLocaleOfAllSites($languageId);
    }

    /**
     * @param string $name Key in the "ctrl" section of TCA that has the name of the field
     */
    private function getControlField(Context $context, string $name): mixed
    {
        $field = $GLOBALS['TCA'][$context->getTable()]['ctrl'][$name] ?? '';

        return $context->getRecord()[$field] ?? 0;
    }

    /**
     * Records outside of pages, such as file metadata, belong to all sites. That is only clear if the sites agree.
     *
     * @throws LocalizedException
     */
    private function getLocaleOfAllSites(int $languageId): Locale
    {
        $locales = [];

        foreach ($this->siteFinder->getAllSites() as $site) {
            $language = $site->getAllLanguages()[$languageId] ?? null;

            if ($language !== null) {
                $locale = $language->getLocale();
                $locales[$this->withRegion ? $locale->getName() : $locale->getLanguageCode()] = $locale;
            }
        }

        if (count($locales) !== 1) {
            throw $locales === []
                ? new LocalizedException('No site has a language with the ID %s.', 1767267881, [$languageId])
                : new LocalizedException(
                    'The language is not clear, because the sites have different ones: %s.',
                    1767267960,
                    [implode(', ', array_keys($locales))]
                );
        }

        return reset($locales);
    }
}
