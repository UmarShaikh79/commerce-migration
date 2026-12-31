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
 * A module that names a Magento permission under the wrong parent stops the whole admin from loading.
 */
class AclTest extends TestCase
{
    /** Magento's own permissions the modules hang from: id => parent id. */
    private const PARENTS = [
        'Magento_Backend::admin' => '',
        'Magento_Backend::content' => 'Magento_Backend::admin',
        'Magento_Backend::content_elements' => 'Magento_Backend::content',
        'Magento_Backend::convert' => 'Magento_Backend::system',
        'Magento_Backend::marketing' => 'Magento_Backend::admin',
        'Magento_Backend::marketing_communications' => 'Magento_Backend::marketing',
        'Magento_Backend::stores' => 'Magento_Backend::admin',
        'Magento_Backend::stores_attributes' => 'Magento_Backend::stores',
        'Magento_Backend::stores_other_settings' => 'Magento_Backend::stores',
        'Magento_Backend::stores_settings' => 'Magento_Backend::stores',
        'Magento_Backend::system' => 'Magento_Backend::admin',
        'Magento_Backend::system_other_settings' => 'Magento_Backend::system',
        'Magento_Catalog::catalog' => 'Magento_Backend::admin',
        'Magento_Catalog::catalog_inventory' => 'Magento_Catalog::catalog',
        'Magento_Config::config' => 'Magento_Backend::stores_settings',
        'Magento_Customer::customer' => 'Magento_Backend::admin',
        'Magento_Reports::report' => 'Magento_Backend::admin',
        'Magento_Reports::customers' => 'Magento_Reports::report',
        'Magento_Sales::sales' => 'Magento_Backend::admin',
        'Magento_Sales::sales_operation' => 'Magento_Sales::sales',
    ];

    public function testModulePermissionsSitUnderMagentosOwnParents(): void
    {
        $files = glob(dirname(__DIR__, 3) . '/magento/CommerceMigration/*/etc/acl.xml');
        $this->assertNotEmpty($files);
        foreach ($files as $file) {
            $this->assertParents(simplexml_load_file($file)->acl->resources, '', $file);
        }
    }

    private function assertParents(\SimpleXMLElement $node, string $parent, string $file): void
    {
        foreach ($node->resource as $resource) {
            $id = (string) $resource['id'];
            if (str_starts_with($id, 'Magento_') && !isset($resource['title'])) {
                $this->assertArrayHasKey($id, self::PARENTS, "$file: unknown Magento permission $id");
                $this->assertSame(self::PARENTS[$id], $parent, "$file: $id is under the wrong parent");
            }

            $this->assertParents($resource, $id, $file);
        }
    }
}
