<?php

declare(strict_types=1);

namespace Mabolek\Highlevel\Tests\Unit\Integration\ContentElement;

use Mabolek\Highlevel\Integration\ContentElement\Pagination;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\TestingFramework\Core\Unit\UnitTestCase;

final class PaginationTest extends UnitTestCase
{
    #[Test]
    public function itemsPerPageMustBePositive(): void
    {
        $this->expectExceptionCode(1767267860);

        new Pagination(0);
    }

    #[Test]
    public function totalNeedsPathToItems(): void
    {
        $this->expectExceptionCode(1767267861);

        new Pagination(total: 'meta.total');
    }
}
