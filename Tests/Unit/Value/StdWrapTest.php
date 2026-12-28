<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Value;

use Mabolek\Highlevel\Value\Transform\StdWrap;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class StdWrapTest extends UnitTestCase
{
    /**
     * If this test fails after updating TYPO3, the core has changed stdWrap. Adjust the list and its order. Do not add
     * functions that evaluate their content, see the class comment of StdWrap.
     */
    #[Test]
    public function functionsMatchCoreInNameAndOrder(): void
    {
        $order = (new \ReflectionClassConstant(ContentObjectRenderer::class, 'STD_WRAP_ORDER'))->getValue();
        $coreFunctions = array_unique(
            array_map(static fn(string $function): string => rtrim($function, '.'), array_keys($order))
        );

        self::assertSame(array_values(array_intersect($coreFunctions, StdWrap::FUNCTIONS)), StdWrap::FUNCTIONS);
    }

    public static function dangerousFunctionDataProvider(): array
    {
        return array_map(
            static fn(string $function): array => [$function],
            [
                'insertData', 'dataWrap', 'data', 'cObject', 'postUserFunc', 'preUserFunc', 'postUserFuncInt',
                'orderedStdWrap', 'stdWrap', 'parseFunc', 'typolink', 'prefixComment', 'debugData',
            ]
        );
    }

    #[Test]
    #[DataProvider('dangerousFunctionDataProvider')]
    public function dangerousFunctionIsNotSupported(string $function): void
    {
        $this->expectExceptionCode(1767267819);

        StdWrap::validate([$function]);
    }

    #[Test]
    public function misleadingOrderThrowsException(): void
    {
        $this->expectExceptionCode(1767267820);
        $this->expectExceptionMessage('trim, case');

        StdWrap::validate(['case', 'trim']);
    }

    #[Test]
    public function correctOrderIsAccepted(): void
    {
        $this->expectNotToPerformAssertions();

        StdWrap::validate(['ifEmpty', 'trim', 'case', 'crop', 'wrap']);
    }
}
