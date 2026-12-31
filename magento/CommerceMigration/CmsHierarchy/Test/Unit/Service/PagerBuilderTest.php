<?php
/**
 * @package CommerceMigration_CmsHierarchy
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CmsHierarchy\Test\Unit\Service;

use CommerceMigration\CmsHierarchy\Service\PagerBuilder;
use PHPUnit\Framework\TestCase;

class PagerBuilderTest extends TestCase
{
    public function testNoLinksUnlessANodeAboveSwitchesThemOn(): void
    {
        $tree = $this->tree(['pager_visibility' => 0]);

        $this->assertNull((new PagerBuilder())->build($tree[2], $tree));
    }

    public function testFirstPageOfAFrame(): void
    {
        $tree = $this->tree(['pager_visibility' => 1, 'pager_frame' => 3, 'pager_jump' => 2]);

        $pager = (new PagerBuilder())->build($tree[2], $tree);

        $this->assertSame([1, 2, 3], array_keys($pager->numbers));
        $this->assertNull($pager->previous);
        $this->assertNull($pager->first);
        $this->assertSame(3, $pager->next->id);
        $this->assertSame(6, $pager->nextJump->id);
        $this->assertSame(9, $pager->lastNumber);
    }

    public function testMiddlePageHasBothEnds(): void
    {
        $tree = $this->tree(['pager_visibility' => 1, 'pager_frame' => 3, 'pager_jump' => 1]);

        $pager = (new PagerBuilder())->build($tree[6], $tree);

        $this->assertSame([4, 5, 6], array_keys($pager->numbers));
        $this->assertSame(2, $pager->first->id);
        $this->assertSame(10, $pager->last->id);
    }

    /**
     * A parent with nine pages below, ids 2 to 10.
     *
     * @param array<string,mixed> $settings
     */
    private function tree(array $settings): array
    {
        $tree = [1 => TreeFixture::node(1, '1', 0, $settings)];
        foreach (range(2, 10) as $id) {
            $tree[$id] = TreeFixture::node($id, '1/' . $id, $id);
        }

        return $tree;
    }
}
