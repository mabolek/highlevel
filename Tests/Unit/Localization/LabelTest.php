<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Localization;

use Mabolek\Highlevel\Localization\Label;
use Mabolek\Highlevel\Localization\LanguageServices;
use Mabolek\Highlevel\Tests\Unit\Value\ContextTestTrait;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Localization\LanguageService;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class LabelTest extends UnitTestCase
{
    use ContextTestTrait;

    #[Test]
    public function translationIsPartOfCacheKey(): void
    {
        $label = $this->createLabel('Hallo');

        self::assertSame('Hallo', $label->resolve($this->createFieldContext()));
        self::assertSame('Hallo', $label->getCacheKeyPart($this->createFieldContext()));
    }

    #[Test]
    public function missingLabelIsNotSilentlyEmpty(): void
    {
        $this->expectExceptionMessage('There is no label "LLL:EXT:a/b.xlf:c".');

        $this->createLabel('')->resolve($this->createFieldContext());
    }

    private function createLabel(string $translation): Label
    {
        $languageService = self::createStub(LanguageService::class);
        $languageService->method('sL')->willReturn($translation);

        $factory = self::createStub(LanguageServiceFactory::class);
        $factory->method('createFromUserPreferences')->willReturn($languageService);

        return new Label(new LanguageServices($factory), 'LLL:EXT:a/b.xlf:c');
    }
}
