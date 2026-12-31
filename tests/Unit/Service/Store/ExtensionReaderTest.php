<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Store;

use CommerceMigration\Service\Store\ExtensionReader;
use PHPUnit\Framework\TestCase;

/**
 * Third party packages and enabled local modules count; Magento's own do not.
 */
final class ExtensionReaderTest extends TestCase
{
    public function testListsExtensions(): void
    {
        $project = sys_get_temp_dir() . '/extensions-' . uniqid();
        mkdir($project . '/app/etc', 0700, true);
        mkdir($project . '/app/code/Vendor/On', 0700, true);
        mkdir($project . '/app/code/Vendor/Off', 0700, true);
        file_put_contents($project . '/composer.lock', json_encode(['packages' => [
            ['name' => 'magento/module-cms', 'type' => 'magento2-module'],
            ['name' => 'vendor/search', 'type' => 'magento2-module'],
            ['name' => 'vendor/library', 'type' => 'library'],
        ]]));
        file_put_contents(
            $project . '/app/etc/config.php',
            "<?php\nreturn ['modules' => ['Vendor_On' => 1, 'Vendor_Off' => 0]];\n"
        );

        self::assertSame(['vendor/search', 'Vendor_On'], (new ExtensionReader())->execute($project));
    }
}
