<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Test\Unit\Model;

use CommerceMigration\CategoryRules\Model\Sorter;
use PHPUnit\Framework\TestCase;

/**
 * The sort orders of the merchandiser.
 */
class SorterTest extends TestCase
{
    private const ROWS = [
        ['id' => 1, 'position' => 1, 'name' => 'b', 'price' => 5.0, 'in_stock' => 0],
        ['id' => 2, 'position' => 2, 'name' => 'A', 'price' => 20.0, 'in_stock' => 1],
        ['id' => 3, 'position' => 3, 'name' => 'c', 'price' => 9.0, 'in_stock' => 1],
    ];

    public function testByNameAndPrice(): void
    {
        $sorter = new Sorter();

        self::assertSame([2, 1, 3], $sorter->sort(self::ROWS, 'name_asc'));
        self::assertSame([2, 3, 1], $sorter->sort(self::ROWS, 'price_desc'));
    }

    public function testOutOfStockGoesLastAndTheRestStay(): void
    {
        self::assertSame([2, 3, 1], (new Sorter())->sort(self::ROWS, 'out_last'));
    }
}
