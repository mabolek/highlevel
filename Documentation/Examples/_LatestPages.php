<?php

declare(strict_types=1);

namespace MyVendor\MyExtension;

use Mabolek\Highlevel\Attribute\YamlObject;
use Mabolek\Highlevel\Cache\CacheKeyPart;
use Mabolek\Highlevel\Context\Context;
use Mabolek\Highlevel\Value\ValueProvider;
use TYPO3\CMS\Core\Database\ConnectionPool;

/**
 * The newest pages, as an example of data that does not come from a REST service.
 */
#[YamlObject('my:LatestPages')]
final readonly class LatestPages implements ValueProvider, CacheKeyPart
{
    public function __construct(
        private ConnectionPool $connectionPool,
        private int $limit = 5,
    ) {}

    public function resolve(Context $context): array
    {
        $queryBuilder = $this->connectionPool->getQueryBuilderForTable('pages');

        return $queryBuilder
            ->select('uid', 'title')
            ->from('pages')
            ->where($queryBuilder->expr()->eq('sys_language_uid', 0))
            ->orderBy('crdate', 'DESC')
            ->addOrderBy('uid', 'DESC')
            ->setMaxResults($this->limit)
            ->executeQuery()
            ->fetchAllAssociative();
    }

    public function getCacheKeyPart(Context $context): string
    {
        // The result is the same everywhere, so all content elements can share it.
        return '';
    }
}
