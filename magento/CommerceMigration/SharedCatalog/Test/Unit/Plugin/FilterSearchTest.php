<?php
/**
 * @package CommerceMigration_SharedCatalog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\SharedCatalog\Test\Unit\Plugin;

use CommerceMigration\SharedCatalog\Plugin\FilterSearch;
use CommerceMigration\SharedCatalog\Service\AccessService;
use Magento\Elasticsearch\ElasticAdapter\SearchAdapter\Mapper;
use Magento\Framework\Search\RequestInterface;
use PHPUnit\Framework\TestCase;

class FilterSearchTest extends TestCase
{
    private const QUERY = ['body' => ['query' => ['bool' => ['must' => [['match_all' => []]]]]]];

    public function testTheStandardSearchIsKeptToTheCatalogsProducts(): void
    {
        $result = $this->build([7, 8]);

        $this->assertSame([['ids' => ['values' => [7, 8]]]], $result['body']['query']['bool']['filter']);
        $this->assertSame([['match_all' => []]], $result['body']['query']['bool']['must']);
    }

    public function testAnEmptyCatalogFindsNothing(): void
    {
        $this->assertSame([['ids' => ['values' => []]]], $this->build([])['body']['query']['bool']['filter']);
    }

    public function testAnUnrestrictedVisitorsSearchIsNotTouched(): void
    {
        $this->assertSame(self::QUERY, $this->build(null));
    }

    /**
     * @param int[]|null $ids
     * @return array<string, mixed>
     */
    private function build(?array $ids): array
    {
        $access = $this->createStub(AccessService::class);
        $access->method('searchableIds')->willReturn($ids);

        return (new FilterSearch($access))->afterBuildQuery(
            $this->createStub(Mapper::class),
            self::QUERY,
            $this->createStub(RequestInterface::class)
        );
    }
}
