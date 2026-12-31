<?php
/**
 * @package CommerceMigration_AdminLog
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\AdminLog\Test\Unit\Service;

use CommerceMigration\AdminLog\Service\ChangeFilter;
use PHPUnit\Framework\TestCase;

class ChangeFilterTest extends TestCase
{
    public function testKeepsOnlyWhatChangedAndNoSecret(): void
    {
        $change = (new ChangeFilter())->execute(
            ['name' => 'Old', 'status' => '1', 'password_hash' => 'a', 'code' => 'x'],
            ['name' => 'New', 'status' => 1, 'password_hash' => 'b', 'code' => 'y', 'rp_token' => 't',
                'api' => '0:3:abc', 'websites' => [1, 2], 'object' => new \stdClass()],
            ['code']
        );

        self::assertSame([['name' => 'Old'], ['name' => 'New', 'websites [0]' => 1, 'websites [1]' => 2]], $change);
    }

    public function testCreatedDeletedAndUnchanged(): void
    {
        $filter = new ChangeFilter();

        self::assertSame([['__was_created' => true], ['a' => 1]], $filter->execute([], ['a' => 1]));
        self::assertSame([['a' => 1], ['__was_deleted' => true]], $filter->execute(['a' => 1], []));
        self::assertNull($filter->execute(['a' => '1'], ['a' => 1]));
    }
}
