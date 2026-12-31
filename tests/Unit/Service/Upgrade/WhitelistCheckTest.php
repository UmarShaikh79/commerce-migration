<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\Service\Upgrade\WhitelistCheck;
use PHPUnit\Framework\TestCase;

/**
 * Only what exists, is listed and is declared nowhere would be lost.
 */
class WhitelistCheckTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/whitelist-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/app/code/Acme/Shop/etc', 0700, true);
        file_put_contents($this->root . '/app/code/Acme/Shop/etc/db_schema.xml', '<schema><table name="a">'
            . '<column name="kept"/></table></schema>');
        file_put_contents($this->root . '/app/code/Acme/Shop/etc/db_schema_whitelist.json', json_encode([
            'a' => ['column' => ['kept' => true, 'left' => true, 'never_there' => true]],
            'b' => ['column' => ['x' => true]],
        ]));
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->root . '/app/code/Acme/Shop/etc/*'));
        foreach (['/app/code/Acme/Shop/etc', '/app/code/Acme/Shop', '/app/code/Acme', '/app/code', '/app', ''] as $dir) {
            rmdir($this->root . $dir);
        }
    }

    public function testWhatWouldBeDroppedIsListed(): void
    {
        $found = (new WhitelistCheck())->execute($this->root, fn ($table, $column) => $column !== 'never_there');

        self::assertSame(['column a.left', 'table b'], $found);
    }
}
