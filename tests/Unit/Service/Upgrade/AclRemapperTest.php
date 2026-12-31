<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\ResourceModel\Upgrade\AclResource;
use CommerceMigration\Service\Upgrade\AclRemapper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

/**
 * A role gets the permission of a replacement only when that module is in the project.
 */
class AclRemapperTest extends TestCase
{
    public function testGrantsOnlyForInstalledModulesAndListsTheRest(): void
    {
        $granted = [];
        $resource = $this->createMock(AclResource::class);
        $resource->method('grant')->willReturnCallback(function (string $ours, array $from) use (&$granted): int {
            $granted[$ours] = $from;

            return 2;
        });
        $resource->method('allowed')->willReturn(['Magento_Company::index', 'Magento_Company::delete']);
        $report = tempnam(sys_get_temp_dir(), 'acl');
        $map = [
            'Magento_Company::index' => ['CommerceMigration_Company::companies'],
            'Magento_Banner::magento_banner' => ['CommerceMigration_DynamicBlocks::manage'],
        ];

        (new AclRemapper($map))->execute($resource, ['CommerceMigration/Company'], $report, fn () => null);

        self::assertSame(['CommerceMigration_Company::companies' => ['Magento_Company::index']], $granted);
        self::assertSame("Magento_Company::delete\n", file_get_contents($report));
        unlink($report);
    }

    public function testEveryMappedPermissionExistsInItsModule(): void
    {
        $root = __DIR__ . '/../../../..';
        foreach (Yaml::parseFile($root . '/config/acl_map.yaml') as $targets) {
            foreach ($targets as $target) {
                [$module] = explode('::', $target);
                $file = $root . '/magento/' . str_replace('_', '/', $module) . '/etc/acl.xml';

                self::assertStringContainsString('id="' . $target . '"', (string) file_get_contents($file), $target);
            }
        }
    }
}
