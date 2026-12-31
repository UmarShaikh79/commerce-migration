<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Assess;

use CommerceMigration\Data\Assess\Package;
use CommerceMigration\Mapper\Assess\AssessRuleMapper;
use CommerceMigration\Service\Assess\Extension\ExtensionAssessor;
use CommerceMigration\Service\Assess\FindingFactory;
use CommerceMigration\Service\Assess\ProjectFiles;
use CommerceMigration\Service\Assess\RuleCatalogue;
use PHPUnit\Framework\TestCase;

/**
 * Disabled, encoded and row_id extensions and used Cloud modules are each told apart.
 */
class ExtensionAssessorTest extends TestCase
{
    private string $root;

    protected function setUp(): void
    {
        $this->root = sys_get_temp_dir() . '/ext-' . bin2hex(random_bytes(4));
        $this->put('app/etc/config.php', "<?php return ['modules' => ['A_Off' => 0, 'A_Key' => 1, 'C_Cloud' => 1]];");
        $this->put('vendor/a/off/etc/module.xml', '<config><module name="A_Off"/></config>');
        $this->put('vendor/a/off/Model.php', "<?php \$c->where('row_id');");
        $this->put('vendor/a/key/etc/module.xml', '<config><module name="A_Key"/></config>');
        $this->put('vendor/a/key/Model.php', "<?php\n\$c->where('row_id');");
        $this->put('vendor/a/key/Good.php', "<?php \$m->getLinkField(); \$c->where('row_id');");
        $this->put('vendor/a/key/Locked.php', '<?php if (!extension_loaded("x")) { echo "ionCube Loader"; }');
        $this->put('vendor/magento/magento-cloud-x/etc/module.xml', '<config><module name="C_Cloud"/></config>');
    }

    protected function tearDown(): void
    {
        $items = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->root, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST
        );
        foreach ($items as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($this->root);
    }

    public function testEachKindIsFound(): void
    {
        $catalogue = new RuleCatalogue(new AssessRuleMapper(), dirname(__DIR__, 4) . '/rules');
        $assessor = new ExtensionAssessor(new ProjectFiles(), new FindingFactory($catalogue));
        $findings = $assessor->execute(
            $this->root,
            [$this->package('a/off'), $this->package('a/key')],
            [$this->package('magento/magento-cloud-x')]
        );

        $found = array_map(fn ($finding) => $finding->getRuleId() . ' ' . $finding->getSubject(), $findings);
        self::assertSame([
            'extensions.disabled a/off',
            'extensions.unreadable a/key',
            'extensions.row_id a/key',
            'dependencies.cloud.keep_used magento/magento-cloud-x',
        ], $found);
        self::assertSame(['vendor/a/key/Model.php:2'], $findings[2]->getLocations());
    }

    private function package(string $name): Package
    {
        return (new Package())->setName($name)->setVersion('1.0.0');
    }

    private function put(string $file, string $content): void
    {
        $path = $this->root . '/' . $file;
        is_dir(dirname($path)) || mkdir(dirname($path), 0700, true);
        file_put_contents($path, $content);
    }
}
