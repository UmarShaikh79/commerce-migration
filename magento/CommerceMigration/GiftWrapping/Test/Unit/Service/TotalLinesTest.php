<?php
/**
 * @package CommerceMigration_GiftWrapping
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftWrapping\Test\Unit\Service;

use CommerceMigration\GiftWrapping\Model\Config;
use CommerceMigration\GiftWrapping\Service\TotalLines;
use Magento\Framework\DataObject;
use PHPUnit\Framework\TestCase;

class TotalLinesTest extends TestCase
{
    /**
     * "Both" gives a row without and a row with tax.
     *
     * @return void
     */
    public function testBoth(): void
    {
        $config = $this->createMock(Config::class);
        $config->method('display')->willReturn(Config::BOTH);
        $source = new DataObject(['gw_price' => 8, 'gw_base_price' => 8, 'gw_tax_amount' => 0.8]);

        $rows = (new TotalLines($config))->rows($source, 'sales_display', 1);

        self::assertSame(['commerce_gw', 'commerce_gw_incl'], array_column($rows, 'code'));
        self::assertSame([8.0, 8.8], array_column($rows, 'value'));
    }
}
