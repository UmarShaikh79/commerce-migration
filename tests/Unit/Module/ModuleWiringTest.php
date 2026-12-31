<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Module;

use PHPUnit\Framework\TestCase;

/**
 * What the replacement modules point at exists: their own classes, templates, scripts and permissions.
 */
class ModuleWiringTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../../magento/CommerceMigration';

    public function testClassesNamedInXmlExist(): void
    {
        $virtual = $this->found('/<virtualType name="(CommerceMigration\\\\[\w\\\\]+)"/', 'xml');
        $missing = [];
        foreach ($this->found('/(?<!name=")(CommerceMigration\\\\[\w\\\\]+\\\\\w+)/', 'xml') as $class) {
            if (isset($virtual[$class])) {
                continue;
            }

            $path = self::ROOT . '/' . str_replace('\\', '/', substr($class, strlen('CommerceMigration\\')));
            $written = preg_replace('#(Factory|/Proxy)$#', '', $path);
            if (file_exists($path . '.php') || file_exists($written . '.php') || is_dir($path)) {
                continue;
            }

            $missing[] = $class;
        }

        self::assertSame([], $missing);
    }

    public function testTemplatesAndScriptsExist(): void
    {
        $missing = [];
        foreach ($this->found('/CommerceMigration_(\w+::[\w\-\/]+\.phtml)/', 'xml') as $reference) {
            [$module, $path] = explode('::', $reference);
            if (glob(self::ROOT . '/' . $module . '/view/*/templates/' . $path) === []) {
                $missing[] = $reference;
            }
        }

        foreach ($this->found('/CommerceMigration_(\w+\/js\/[\w\-\/]+)/', 'phtml') as $reference) {
            [$module, $path] = explode('/', $reference, 2);
            if (glob(self::ROOT . '/' . $module . '/view/*/web/' . $path . '.js') === []) {
                $missing[] = $reference;
            }
        }

        self::assertSame([], $missing);
    }

    public function testPermissionsUsedAreDeclared(): void
    {
        $declared = $this->found('/<resource id="(CommerceMigration_\w+::\w+)" title/', 'xml');
        $used = $this->found('/resource="(CommerceMigration_\w+::\w+)"/', 'xml')
            + $this->found('/ADMIN_RESOURCE = \'(CommerceMigration_\w+::\w+)\'/', 'php');

        self::assertSame([], array_keys(array_diff_key($used, $declared)));
    }

    /**
     * @return array<string, string> Each first match found in files of the extension, keyed by itself.
     */
    private function found(string $pattern, string $extension): array
    {
        $found = [];
        $files = new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator(self::ROOT));
        foreach ($files as $file) {
            if ($file->getExtension() !== $extension) {
                continue;
            }

            preg_match_all($pattern, (string) file_get_contents($file->getPathname()), $matches);
            foreach ($matches[1] as $match) {
                $found[$match] = $match;
            }
        }

        return $found;
    }
}
