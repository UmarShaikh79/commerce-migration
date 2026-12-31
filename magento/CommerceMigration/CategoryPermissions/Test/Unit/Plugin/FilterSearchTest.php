<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Test\Unit\Plugin;

use CommerceMigration\CategoryPermissions\Plugin\FilterSearch;
use CommerceMigration\CategoryPermissions\Service\AccessService;
use Magento\Elasticsearch\ElasticAdapter\SearchAdapter\Mapper;
use Magento\Framework\Search\RequestInterface;
use PHPUnit\Framework\TestCase;

/**
 * Hidden products are left out of the search query.
 */
class FilterSearchTest extends TestCase
{
    public function testTheStandardQueryExcludesHiddenProducts(): void
    {
        $result = $this->plugin([7, 9])->afterBuildQuery(
            $this->createMock(Mapper::class),
            ['body' => ['query' => ['bool' => ['must' => []]]]],
            $this->createMock(RequestInterface::class)
        );

        self::assertSame([['ids' => ['values' => [7, 9]]]], $result['body']['query']['bool']['must_not']);
    }

    public function testAnElasticSuiteProductQueryIsWrappedAndOtherIndexesAreLeft(): void
    {
        $products = new class {
            public function getIndex(): string
            {
                return 'store_default_catalog_product';
            }
        };
        $categories = new class {
            public function getIndex(): string
            {
                return 'store_default_catalog_category';
            }
        };
        $query = ['query' => ['match_all' => []]];

        $wrapped = $this->plugin([7])->afterBuildSearchRequest(new \stdClass(), $query, $products);

        self::assertSame([['match_all' => []]], $wrapped['query']['bool']['must']);
        self::assertSame([['ids' => ['values' => [7]]]], $wrapped['query']['bool']['must_not']);
        self::assertSame($query, $this->plugin([7])->afterBuildSearchRequest(new \stdClass(), $query, $categories));
    }

    /**
     * @param int[] $hidden
     */
    private function plugin(array $hidden): FilterSearch
    {
        $access = $this->createMock(AccessService::class);
        $access->method('hiddenProductIds')->willReturn($hidden);

        return new FilterSearch($access);
    }
}
