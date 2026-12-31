<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Test\Unit\Service;

use CommerceMigration\CmsHierarchy\Data\Menu;
use CommerceMigration\CmsHierarchy\Service\MenuBuilder;
use PHPUnit\Framework\TestCase;

class MenuBuilderTest extends TestCase
{
    public function testNoMenuUnlessTheTopOfTheTreeAsksForOne(): void
    {
        $tree = $this->tree([]);

        $this->assertNull((new MenuBuilder())->build($tree[2], $tree));
    }

    public function testShowsTheLevelsAboveAndOneBelow(): void
    {
        $tree = $this->tree(['menu_visibility' => 1]);

        $menu = (new MenuBuilder())->build($tree[2], $tree);

        $this->assertSame([0 => [1], 1 => [2, 3], 2 => [4]], $this->ids($menu));
    }

    public function testBriefMenuKeepsThePathAndTheChildren(): void
    {
        $tree = $this->tree(['menu_visibility' => 1, 'menu_brief' => 1]);

        $menu = (new MenuBuilder())->build($tree[2], $tree);

        $this->assertSame([0 => [1], 1 => [2], 2 => [4]], $this->ids($menu));
    }

    public function testDepthStopsTheLevelsBelow(): void
    {
        $tree = $this->tree(['menu_visibility' => 1, 'menu_levels_down' => 2]);

        $menu = (new MenuBuilder())->build($tree[2], $tree);

        $this->assertSame([0 => [1], 1 => [2, 3]], $this->ids($menu));
    }

    /**
     * @param array<string,mixed> $top
     */
    private function tree(array $top): array
    {
        return [
            1 => TreeFixture::node(1, '1', 0, $top),
            2 => TreeFixture::node(2, '1/2', 0),
            3 => TreeFixture::node(3, '1/3', 1),
            4 => TreeFixture::node(4, '1/2/4', 0),
        ];
    }

    private function ids(Menu $menu): array
    {
        $ids = array_map('array_keys', $menu->items);
        ksort($ids);

        return $ids;
    }
}
