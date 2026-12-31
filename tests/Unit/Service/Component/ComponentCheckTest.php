<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Component;

use CommerceMigration\Mapper\Component\ComponentMapper;
use CommerceMigration\ResourceModel\Store\StoreDatabase;
use CommerceMigration\Service\Component\ComponentCheck;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * Data in an unbuilt blocker stops the stage unless someone accepted it.
 */
final class ComponentCheckTest extends TestCase
{
    /**
     * @return array<string, array{bool, string, array, int}>
     */
    public static function cases(): array
    {
        $accepted = ['gift_card' => ['by' => 'Owner', 'reason' => 'not used']];

        return [
            'blocker' => [true, 'to_build', [], 1],
            'accepted' => [true, 'to_build', $accepted, 0],
            'built' => [true, 'built', [], 0],
            'not a blocker' => [false, 'to_build', [], 0],
        ];
    }

    #[DataProvider('cases')]
    public function testFailures(bool $blocker, string $status, array $accepted, int $failures): void
    {
        $components = (new ComponentMapper())->map([[
            'order' => 1,
            'id' => 'gift_card',
            'status' => $status,
            'go_live_blocker' => $blocker,
            'tables' => ['magento_giftcard*'],
        ]]);
        $database = $this->createStub(StoreDatabase::class);
        $database->method('tablesMatching')->willReturn(['magento_giftcard_amount']);
        $database->method('rowCount')->willReturn(3);

        $results = (new ComponentCheck())->execute($components, $database, $accepted);

        self::assertCount($failures, $results[0]->getFailures());
    }

    public function testComponentWithoutDataIsLeftOut(): void
    {
        $components = (new ComponentMapper())->map(
            [['order' => 1, 'id' => 'rma', 'status' => 'to_build', 'go_live_blocker' => true, 'tables' => ['rma']]]
        );
        $database = $this->createStub(StoreDatabase::class);
        $database->method('tablesMatching')->willReturn([]);

        self::assertSame([], (new ComponentCheck())->execute($components, $database, []));
    }

    public function testRowsWithoutASignOfUseDoNotBlock(): void
    {
        $components = (new ComponentMapper())->map([[
            'order' => 1,
            'id' => 'gift_card',
            'status' => 'to_build',
            'go_live_blocker' => true,
            'tables' => ['magento_giftcard*'],
            'used_when' => [['table' => 'magento_giftcardaccount'], ['setting' => 'a/b/c']],
        ]]);
        $database = $this->createStub(StoreDatabase::class);
        $database->method('tablesMatching')->willReturn(['magento_giftcardaccount_pool']);
        $database->method('rowCount')->willReturn(1000);

        $results = (new ComponentCheck())->execute($components, $database, []);

        self::assertSame([], $results[0]->getFailures());
    }

    public function testEveryListedSignCanBeRead(): void
    {
        $list = Yaml::parseFile(dirname(__DIR__, 4) . '/docs/components.yaml')['components'];
        $database = $this->createStub(StoreDatabase::class);
        $database->method('tablesMatching')->willReturn(['any']);
        $database->method('rowCount')->willReturn(1);
        $database->method('restrictedRoleCount')->willReturn(1);

        $results = (new ComponentCheck())->execute((new ComponentMapper())->map($list), $database, []);

        self::assertCount(count($list), $results);
    }
}
