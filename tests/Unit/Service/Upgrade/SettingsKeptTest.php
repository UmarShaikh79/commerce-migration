<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\Service\Upgrade\SettingsKept;
use PHPUnit\Framework\TestCase;

/**
 * A lost setting fails the upgrade; a changed one is named and its value is not.
 */
class SettingsKeptTest extends TestCase
{
    public function testLostAndChangedAreTold(): void
    {
        $result = (new SettingsKept())->execute(
            $this->database(['a' => '1', 'b' => 'secret', 'c' => null, 'crontab/x/schedule/cron_expr' => '1']),
            $this->database(['b' => 'other', 'c' => null, 'd' => 'new'])
        );

        self::assertSame(['default/0/a: the setting is gone'], $result->getFailures());
        self::assertSame(['default/0/b', 'default/0/crontab/x/schedule/cron_expr'], $result->getWarnings());
    }

    private function database(array $settings): ConvertDatabase
    {
        $statement = $this->createStub(\PDOStatement::class);
        $rows = [];
        foreach ($settings as $path => $value) {
            $rows[] = ['scope' => 'default', 'scope_id' => '0', 'path' => $path, 'value' => $value];
        }

        $statement->method('getIterator')->willReturn(new \ArrayIterator($rows));
        $database = $this->createStub(ConvertDatabase::class);
        $database->method('rows')->willReturn($statement);

        return $database;
    }
}
