<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\Service\Upgrade\Module\UnlinkedWebsiteModule;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * The module goes only where a website has no stock and there are configurable products.
 */
final class UnlinkedWebsiteModuleTest extends TestCase
{
    /**
     * @return array<string, array{string[], bool, string}>
     */
    public static function stores(): array
    {
        return [
            'every website has a stock' => [[], true, ''],
            'nothing configurable' => [['b'], false, ''],
            'needed' => [['b'], true, 'websites without a stock: b'],
        ];
    }

    #[DataProvider('stores')]
    public function testReason(array $websites, bool $configurable, string $expected): void
    {
        $database = $this->createStub(ConvertDatabase::class);
        $database->method('websitesWithoutStock')->willReturn($websites);
        $database->method('hasConfigurableProducts')->willReturn($configurable);

        self::assertSame($expected, (new UnlinkedWebsiteModule())->reason($database));
    }
}
