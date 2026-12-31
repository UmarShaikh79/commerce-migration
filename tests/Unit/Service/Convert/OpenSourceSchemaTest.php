<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Convert;

use CommerceMigration\Exception\ConvertException;
use CommerceMigration\Mapper\Convert\TableKeyMapper;
use CommerceMigration\Service\Convert\OpenSourceSchema;
use PHPUnit\Framework\TestCase;

/**
 * Keys are read from the target project's db_schema.xml.
 */
final class OpenSourceSchemaTest extends TestCase
{
    private string $project;

    protected function setUp(): void
    {
        $this->project = sys_get_temp_dir() . '/schema-' . bin2hex(random_bytes(4));
        mkdir($this->project . '/vendor/magento/module-a/etc', 0700, true);
        file_put_contents($this->project . '/vendor/magento/module-a/etc/db_schema.xml', <<<'XML'
<schema xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance">
    <table name="t">
        <constraint xsi:type="primary" referenceId="PRIMARY"><column name="id"/></constraint>
        <constraint xsi:type="foreign" referenceId="FK" column="p" referenceTable="parent" referenceColumn="id"
                    onDelete="CASCADE"/>
        <index referenceId="I" indexType="btree"><column name="a"/><column name="b"/></index>
    </table>
</schema>
XML);
    }

    protected function tearDown(): void
    {
        unlink($this->project . '/vendor/magento/module-a/etc/db_schema.xml');
        $folders = ['/vendor/magento/module-a/etc', '/vendor/magento/module-a', '/vendor/magento', '/vendor', ''];
        foreach ($folders as $dir) {
            rmdir($this->project . $dir);
        }
    }

    public function testKeysAreRead(): void
    {
        [$primary, $foreign, $index] = (new OpenSourceSchema(new TableKeyMapper()))->load($this->project)['t'];

        self::assertSame(['id'], $primary->getColumns());
        self::assertSame(['parent', 'CASCADE'], [$foreign->getParent(), $foreign->getOnDelete()]);
        self::assertSame(['a', 'b'], $index->getColumns());
    }

    public function testAFolderWithoutMagentoIsRefused(): void
    {
        $this->expectException(ConvertException::class);

        (new OpenSourceSchema(new TableKeyMapper()))->load($this->project . '/none');
    }
}
