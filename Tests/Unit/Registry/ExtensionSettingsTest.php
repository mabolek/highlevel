<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Registry;

use Mabolek\Highlevel\Registry\ExtensionSettings;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\ExtensionConfiguration;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class ExtensionSettingsTest extends UnitTestCase
{
    private const VARIABLE = 'HIGHLEVEL_MY_EXTENSION_APIKEY';

    protected function tearDown(): void
    {
        putenv(self::VARIABLE);

        parent::tearDown();
    }

    #[Test]
    public function settingIsReturned(): void
    {
        self::assertSame('from setting', $this->createSubject()->get('my_extension', 'apiKey'));
    }

    #[Test]
    public function environmentVariableTakesPrecedence(): void
    {
        putenv(self::VARIABLE . '=from environment');

        self::assertSame('from environment', $this->createSubject()->get('my_extension', 'apiKey'));
    }

    private function createSubject(): ExtensionSettings
    {
        $extensionConfiguration = self::createStub(ExtensionConfiguration::class);
        $extensionConfiguration->method('get')->willReturnMap([['my_extension', 'apiKey', 'from setting']]);

        return new ExtensionSettings($extensionConfiguration);
    }
}
