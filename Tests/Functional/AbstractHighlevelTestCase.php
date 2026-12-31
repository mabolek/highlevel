<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Functional;

use Mabolek\HighlevelTest\Service;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

/**
 * Test instances are not in Composer mode, so these tests cover finding extensions in classic mode as well.
 */
abstract class AbstractHighlevelTestCase extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = [
        'typo3/cms-dashboard',
        'typo3/cms-filelist',
        'typo3/cms-filemetadata',
        'typo3/cms-fluid-styled-content',
    ];

    protected array $testExtensionsToLoad = [
        'typo3conf/ext/highlevel',
        'typo3conf/ext/highlevel/Tests/Functional/Fixtures/Extensions/highlevel_test',
    ];

    protected array $configurationToUseInTestInstance = [
        'EXTENSIONS' => [
            'highlevel_test' => [
                'apiKey' => 'secret-key',
                'fields' => 'pages.title, *.subheader',
            ],
        ],
        'GFX' => [
            'processor' => 'ImageMagick',
            'processor_enabled' => true,
            'processor_path' => '/usr/bin/',
        ],
        'HTTP' => [
            'handler' => [
                'service' => Service::class . '::middleware',
            ],
        ],
    ];

    protected function setUp(): void
    {
        parent::setUp();

        Service::reset();
    }

    protected function skipWithoutImageProcessing(): void
    {
        if (!is_file('/usr/bin/convert')) {
            self::markTestSkipped('ImageMagick is not installed.');
        }
    }
}
