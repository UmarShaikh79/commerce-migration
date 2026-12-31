<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Assess;

use CommerceMigration\Data\Assess\AssessFinding;
use CommerceMigration\Service\Assess\FindingFactory;
use CommerceMigration\Service\Assess\VersionSupportCheck;
use PHPUnit\Framework\TestCase;

/**
 * An extension is listed only when a version it asks for is not the one the target has.
 */
class VersionSupportCheckTest extends TestCase
{
    public function testOnlyExtensionsThatDoNotAcceptTheTargetAreListed(): void
    {
        $base = sys_get_temp_dir() . '/support-' . bin2hex(random_bytes(6));
        $this->lock($base . '/old', [
            $this->package('acme/fits', ['magento/framework' => '>=102', 'php' => '>=7.4']),
            $this->package('acme/old', ['magento/framework' => '^102.0']),
            $this->package('acme/elsewhere', ['other/library' => '^1.0']),
        ]);
        $this->lock($base . '/new', [['name' => 'magento/framework', 'version' => '103.0.9']]);
        $factory = $this->createMock(FindingFactory::class);
        $listed = [];
        $factory->method('create')->willReturnCallback(
            function (string $rule, string $subject, string $detail) use (&$listed): AssessFinding {
                $listed[] = [$rule, $subject, $detail];

                return new AssessFinding();
            }
        );

        $findings = (new VersionSupportCheck($factory))->execute($base . '/old', $base . '/new');
        exec('rm -rf ' . escapeshellarg($base));

        self::assertCount(1, $findings);
        self::assertSame('acme/old', $listed[0][1]);
        self::assertSame('1.0.0 asks for magento/framework ^102.0 (the target has 103.0.9)', $listed[0][2]);
    }

    private function package(string $name, array $require): array
    {
        return ['name' => $name, 'version' => '1.0.0', 'type' => 'magento2-module', 'require' => $require];
    }

    private function lock(string $folder, array $packages): void
    {
        mkdir($folder, 0700, true);
        file_put_contents($folder . '/composer.lock', json_encode(['packages' => $packages]));
    }
}
