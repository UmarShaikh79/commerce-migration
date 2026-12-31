<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Code;

use CommerceMigration\Data\Finding;
use CommerceMigration\Service\Assess\ProjectFiles;
use CommerceMigration\Service\Code\ClassUsage;
use CommerceMigration\Service\Code\LinkFieldInjector;
use CommerceMigration\Service\Code\LinkFieldSafety;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

/**
 * Which classes and changes are refused, on a made-up module.
 */
final class LinkFieldSafetyTest extends TestCase
{
    private const FILE = 'app/code/Acme/Shop/Data.php';
    private const TARGET = "<?php\nnamespace Acme\\Shop;\n\nclass Data\n{\n}\n";

    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/safety-' . bin2hex(random_bytes(4));
        mkdir($this->root . '/app/code/Acme/Shop/etc', 0700, true);
        file_put_contents($this->root . '/' . self::FILE, self::TARGET);
    }

    protected function tearDown(): void
    {
        array_map('unlink', glob($this->root . '/app/code/Acme/Shop/{,etc/}*.{php,xml}', GLOB_BRACE) ?: []);
        foreach (['/app/code/Acme/Shop/etc', '/app/code/Acme/Shop', '/app/code/Acme', '/app/code', '/app', ''] as $dir) {
            rmdir($this->root . $dir);
        }
    }

    /**
     * @return array<string, array{string, bool}>
     */
    public static function others(): array
    {
        return [
            'same short name, other class' => ['use Vendor\Config\Data; class B extends Data {}', false],
            'extends it by import' => ['use Acme\Shop\Data; class B extends Data {}', true],
            'extends it by alias' => ['use Acme\Shop\Data as Base; class B extends Base {}', true],
            'extends it by group import' => ['use Acme\{Shop\Data}; class B extends Data {}', true],
            'extends it in full' => ['class B extends \Acme\Shop\Data {}', true],
            'creates it' => ['use Acme\Shop\Data; class B { function a() { return new Data(); } }', true],
        ];
    }

    #[DataProvider('others')]
    public function testOtherClassesThatUseIt(string $code, bool $refused): void
    {
        file_put_contents($this->root . '/app/code/Acme/Shop/B.php', "<?php\nnamespace Acme\\Other;\n" . $code . "\n");

        self::assertSame($refused, $this->safety()->constructorMustStay($this->root, self::FILE));
    }

    public function testModuleWithItsOwnRowIdTableIsRefused(): void
    {
        $schema = '<schema><table name="x"><column xsi:type="int" name="row_id"/></table></schema>';
        file_put_contents($this->root . '/app/code/Acme/Shop/etc/db_schema.xml', $schema);

        self::assertStringContainsString('own table', $this->safety()->classProblem($this->root, self::FILE));
    }

    public function testAVariableFromAnotherFunctionIsRefused(): void
    {
        $source = "<?php\nclass A {\n function a() { \$field = 1; }\n function b(\$c) {\n  \$c->where('row_id');\n }\n}\n";
        $finding = new Finding();
        $finding->setStartLine(5);
        $finding->setEndLine(5);
        $call = '$this->getMigrationLinkField(X::class)';

        self::assertStringContainsString('$field', $this->safety()->changeProblem($source, $finding, "\$c->where(\$field . $call);"));
        self::assertSame('', $this->safety()->changeProblem($source, $finding, "\$c->where($call);"));
    }

    public static function changes(): array
    {
        $call = '$this->getMigrationLinkField(\\A\\B::class)';

        return [
            'string column' => ["'e.row_id = d.row_id',", "'e.' . $call . ' = d.' . $call,", true],
            'array key' => ["\$data['row_id'] = 1;", "\$data[$call] = 1;", true],
            'getter' => ['$id = $p->getRowId();', "\$id = \$p->getData($call);", true],
            'other column too' => ["'a.row_id = b.row_id'", "'a.' . $call . ' = b.entity_id'", false],
            'lost condition' => ["'a.row_id = b.row_id and b.on = 1'", "'a.' . $call . ' = b.' . $call", false],
            'new placeholder' => ["'row_id IN (%s)', \$ids", "'%s IN (%s)', $call, \$ids", false],
            'comma moved into the string' => [
                "f('e.row_id = d.row_id',\n['d.value']);",
                "f('e.' . $call . ' = d.' . $call . ','\n['d.value']);",
                false,
            ],
            'string over two lines' => [
                "\$q = 'select a.row_id, b\nfrom t';",
                "\$q = 'select a.' . $call . ', b\nfrom t';",
                true,
            ],
            'inside double quotes' => ['$q = "a.row_id = $id";', '$q = "a." . ' . $call . ' . " = $id";', true],
        ];
    }

    #[DataProvider('changes')]
    public function testOnlyTheColumnNameMayChange(string $before, string $after, bool $allowed): void
    {
        self::assertSame($allowed, $this->safety()->onlyColumnChanged($before, $after));
    }

    private function safety(): LinkFieldSafety
    {
        $injector = new LinkFieldInjector();
        $classUsage = new ClassUsage();
        $files = new ProjectFiles();

        return new LinkFieldSafety($injector, $classUsage, $files);
    }

    public function testAFileThatStillReadsTheOldColumnIsSeen(): void
    {
        self::assertTrue($this->safety()->stillReadsColumn("<?php \$id = \$record['row_id'];"));
        self::assertTrue($this->safety()->stillReadsColumn('<?php $id = $product->getRowId();'));
        self::assertFalse($this->safety()->stillReadsColumn("<?php \$sql = 'a.row_id = b.row_id';"));
    }
}
