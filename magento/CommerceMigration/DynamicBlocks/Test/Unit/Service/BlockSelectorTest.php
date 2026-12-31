<?php
/**
 * @package CommerceMigration_DynamicBlocks
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\DynamicBlocks\Test\Unit\Service;

use CommerceMigration\DynamicBlocks\Data\Selection;
use CommerceMigration\DynamicBlocks\Data\Visitor;
use CommerceMigration\DynamicBlocks\Model\ResourceModel\Banners;
use CommerceMigration\DynamicBlocks\Service\BlockSelector;
use CommerceMigration\DynamicBlocks\Service\ProductRules;
use Magento\Cms\Model\Template\FilterProvider;
use Magento\Email\Model\Template\Filter;
use PHPUnit\Framework\TestCase;

class BlockSelectorTest extends TestCase
{
    public function testFixedModeKeepsTheListedOrderAndDropsWhatTheVisitorMayNotSee(): void
    {
        $banners = $this->createMock(Banners::class);
        $banners->method('idsWithoutRules')->willReturn([1, 2, 3]);
        $banners->method('idsForCatalogRules')->willReturn([]);
        $banners->method('idsForCartRules')->willReturn([4]);
        $banners->method('visibleContents')->willReturn([1 => 'one', 4 => 'four']);

        $blocks = $this->selector($banners)->select($this->selection('fixed', [4, 3, 1, 9]), $this->visitor());

        $this->assertSame([4, 1], array_column($blocks, 'id'));
    }

    public function testFixedModeWithoutIdsShowsNothing(): void
    {
        $selector = $this->selector($this->createMock(Banners::class));

        $this->assertSame([], $selector->select($this->selection('fixed', []), $this->visitor()));
    }

    public function testBlocksOfOtherTypesAreLeftOut(): void
    {
        $banners = $this->createMock(Banners::class);
        $banners->method('idsForCartRules')->willReturn([1, 2, 3]);
        $banners->method('visibleContents')->willReturn([1 => 'one', 2 => 'two', 3 => 'three']);
        $banners->method('types')->willReturn([1 => ['footer'], 2 => ['header']]);
        $selection = new Selection('salesrule', [], ['footer'], 1, 0);

        $blocks = $this->selector($banners)->select($selection, $this->visitor());

        $this->assertSame([1, 3], array_column($blocks, 'id'));
    }

    private function selector(Banners $banners): BlockSelector
    {
        $filter = $this->createMock(Filter::class);
        $filter->method('setStoreId')->willReturnSelf();
        $filter->method('filter')->willReturnArgument(0);
        $filters = $this->createMock(FilterProvider::class);
        $filters->method('getPageFilter')->willReturn($filter);

        return new BlockSelector($banners, $this->createMock(ProductRules::class), $filters);
    }

    private function selection(string $mode, array $ids): Selection
    {
        return new Selection($mode, $ids, [], 1, 0);
    }

    private function visitor(): Visitor
    {
        return new Visitor([], [5], 1, 0);
    }
}
