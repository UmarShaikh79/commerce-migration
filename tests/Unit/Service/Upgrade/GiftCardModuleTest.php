<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\Service\Upgrade\Module\GiftCardModule;
use PHPUnit\Framework\TestCase;

/**
 * The module goes only where gift cards were used.
 */
final class GiftCardModuleTest extends TestCase
{
    public function testNotNeededWithoutUse(): void
    {
        $database = $this->createStub(ConvertDatabase::class);
        $database->method('countGiftCardUse')->willReturn(0);

        self::assertSame('', (new GiftCardModule())->reason($database));
    }

    public function testNeededWithUse(): void
    {
        $database = $this->createStub(ConvertDatabase::class);
        $database->method('countGiftCardUse')->willReturn(3);

        self::assertSame('3 gift card records', (new GiftCardModule())->reason($database));
    }
}
