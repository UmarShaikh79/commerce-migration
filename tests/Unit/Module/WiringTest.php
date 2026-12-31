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
 * A config file that names a missing class stops the store from compiling.
 */
class WiringTest extends TestCase
{
    public function testEveryModuleClassNamedInConfigExists(): void
    {
        $root = dirname(__DIR__, 3) . '/magento/';
        $files = new \RegexIterator(
            new \RecursiveIteratorIterator(new \RecursiveDirectoryIterator($root)),
            '/\.xml$/'
        );
        $missing = [];
        foreach ($files as $file) {
            // Factories, proxies and interceptors are written by Magento, so only the class behind them is checked.
            $config = (string) file_get_contents((string) $file);
            preg_match_all('/CommerceMigration\\\\[A-Za-z0-9_\\\\]+/', $config, $found);
            foreach (array_unique($found[0]) as $class) {
                $class = preg_replace('/(Factory|\\\\Proxy|\\\\Interceptor)$/', '', $class);
                if (!is_file($root . str_replace('\\', '/', $class) . '.php')) {
                    $missing[] = str_replace($root, '', (string) $file) . ': ' . $class;
                }
            }
        }

        $this->assertSame([], $missing);
    }

    /**
     * Two modules naming the same GraphQL field silently replace each other's answer.
     */
    public function testNoTwoModulesDeclareTheSameGraphQlField(): void
    {
        $owners = [];
        foreach (glob(dirname(__DIR__, 3) . '/magento/CommerceMigration/*/etc/schema.graphqls') as $file) {
            $schema = (string) file_get_contents($file);
            preg_match_all('/^(type|input) (\w+)[^{\n]*\{(.*?)^\}/ms', $schema, $types, PREG_SET_ORDER);
            foreach ($types as [, , $type, $body]) {
                preg_match_all('/^\s+(\w+)\s*[(:]/m', $body, $fields);
                foreach ($fields[1] as $field) {
                    $owners[$type . '.' . $field][] = basename(dirname($file, 2));
                }
            }
        }

        $this->assertNotEmpty($owners);
        $this->assertSame([], array_filter($owners, fn (array $modules) => count(array_unique($modules)) > 1));
    }
}
