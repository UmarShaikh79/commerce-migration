<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Module;

use PHPUnit\Framework\TestCase;

/**
 * The module guides must not send a reader to something that is no longer there.
 */
class ModuleGuideTest extends TestCase
{
    private const ROOT = __DIR__ . '/../../..';

    public function testEveryModuleHasAGuideInTheIndex(): void
    {
        $index = (string) file_get_contents(self::ROOT . '/docs/modules/README.md');
        foreach ($this->modules() as $module) {
            $this->assertFileExists(self::ROOT . "/magento/CommerceMigration/$module/README.md");
            $this->assertStringContainsString("/CommerceMigration/$module/README.md)", $index);
        }
    }

    public function testNamedFilesAndServiceMethodsExist(): void
    {
        foreach ($this->modules() as $module) {
            $folder = self::ROOT . "/magento/CommerceMigration/$module/";
            $guide = (string) file_get_contents($folder . 'README.md');
            preg_match_all('#\b(?:Service|Model|Cron|Observer|Plugin)/[\w/]*\.php#', $guide, $files);
            foreach ($files[0] as $file) {
                $this->assertFileExists($folder . $file, "$module guide");
            }

            $this->assertMethodsExist($module, $folder, $guide);
        }
    }

    private function assertMethodsExist(string $module, string $folder, string $guide): void
    {
        foreach (array_slice(explode("\n### `", $guide), 1) as $part) {
            [$file] = explode('`', $part, 2);
            [$section] = explode("\n## ", $part, 2);
            $code = (string) file_get_contents($folder . $file);
            preg_match_all('/^- `(\w+)\(/m', $section, $methods);
            foreach ($methods[1] as $method) {
                $this->assertStringContainsString("function $method(", $code, "$module guide, $file");
            }
        }
    }

    private function modules(): array
    {
        $folders = glob(self::ROOT . '/magento/CommerceMigration/*', GLOB_ONLYDIR);

        return array_map('basename', (array) $folders);
    }
}
