<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Assess;

use CommerceMigration\Service\Assess\AssessFactory;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Console\Tester\CommandTester;

/**
 * Runs the assess command on a made-up project.
 */
final class AssessProjectServiceTest extends TestCase
{
    private const TOOL_DIR = __DIR__ . '/../../../..';
    private const PROJECT = self::TOOL_DIR . '/tests/fixtures/assess/project';

    private static string $outputDir;

    /** @var array<int, array<string, mixed>> */
    private static array $rows;

    private static string $report;

    public static function setUpBeforeClass(): void
    {
        self::$outputDir = sys_get_temp_dir() . '/assess-test-' . bin2hex(random_bytes(4));
        $tester = self::tester();
        $tester->execute(['project' => self::PROJECT, '--output' => self::$outputDir]);
        $json = (string) file_get_contents(self::$outputDir . '/report.json');
        self::$rows = json_decode($json, true, 512, JSON_THROW_ON_ERROR);
        self::$report = (string) file_get_contents(self::$outputDir . '/report.md');
    }

    public static function tearDownAfterClass(): void
    {
        unlink(self::$outputDir . '/report.json');
        unlink(self::$outputDir . '/report.md');
        rmdir(self::$outputDir);
    }

    public function testEachPackageGetsItsRule(): void
    {
        $expected = [
            'magento/product-enterprise-edition' => 'dependencies.edition.replace',
            'magento/module-old-base' => 'dependencies.edition.replace',
            'magento/module-reward' => 'dependencies.commerce.remove',
            'magento/module-company' => 'dependencies.b2b.replace',
            'magento/module-mystery' => 'dependencies.magento.unknown',
            'magento/quality-patches' => 'dependencies.cloud.remove',
            'acme/needs-company' => 'dependencies.vendor.blocked',
            'acme/local' => 'dependencies.local.keep',
        ];
        foreach ($expected as $package => $rule) {
            self::assertSame([$rule], $this->rulesFor($package), $package);
        }

        self::assertSame([], $this->rulesFor('magento/module-catalog'));
        self::assertSame([], $this->rulesFor('vendorlib/library'));
        self::assertSame([], $this->rulesFor('partner/bundled'));
        self::assertStringContainsString('- partner/bundled 1.0.0', self::$report);
        self::assertStringContainsString('- acme/plain-extension 1.0.0', self::$report);
    }

    public function testOwnCodeFindings(): void
    {
        $keys = ['custom.key.link_field', 'custom.schema.reference', 'custom.setup.patch'];
        self::assertEqualsCanonicalizing($keys, $this->rulesFor('Acme/Keys'));
        self::assertEqualsCanonicalizing(['custom.staging', 'custom.module.disable'], $this->rulesFor('Acme/Points'));
        self::assertSame(['custom.dependency.unused'], $this->rulesFor('Acme/Declared'));
        self::assertSame(['custom.theme.override'], $this->rulesFor('Acme/base'));
    }

    public function testCreatedInAndTestFoldersAreIgnored(): void
    {
        $locations = [];
        foreach (self::$rows as $row) {
            $locations = array_merge($locations, $row['locations']);
        }

        self::assertNotContains('app/code/Acme/Keys/Model/Query.php:7', $locations);
        self::assertSame([], preg_grep('#/Test/#', $locations));
    }

    public function testPatchesAreClassifiedByWhatTheyChange(): void
    {
        self::assertSame(['security.patch.commerce', 'dependencies.hotfix.drop'], $this->rulesFor('m2-hotfixes/commerce.patch'));
        self::assertSame(['security.patch.unknown', 'dependencies.hotfix.drop'], $this->rulesFor('m2-hotfixes/sub/core.patch'));
        self::assertSame(['security.patch.own', 'dependencies.hotfix.drop'], $this->rulesFor('m2-hotfixes/own.patch'));
        self::assertSame(['security.patch.unknown', 'dependencies.hotfix.drop'], $this->rulesFor('m2-hotfixes/mixed.patch'));
        self::assertSame(['security.patch.vendor'], $this->rulesFor('acme/plain-extension: Fix a thing'));
    }

    public function testABrokenDatabaseFileDoesNotShowItsContent(): void
    {
        $file = self::$outputDir . '/db.yaml';
        file_put_contents($file, "database: shop\nuser: a\npassword: Made Up: Secret\n");
        $tester = self::tester();
        $status = $tester->execute(['project' => self::PROJECT, '--db' => $file]);
        unlink($file);

        self::assertSame(1, $status);
        self::assertStringNotContainsString('Made Up', $tester->getDisplay());
    }

    public function testReportInsideTheProjectIsRefused(): void
    {
        $tester = self::tester();
        $status = $tester->execute(['project' => self::PROJECT, '--output' => self::PROJECT . '/run']);

        self::assertSame(1, $status);
        self::assertDirectoryDoesNotExist(self::PROJECT . '/run');
    }

    private static function tester(): CommandTester
    {
        $factory = new AssessFactory();
        $command = $factory->createCommand(self::TOOL_DIR);
        $tester = new CommandTester($command);

        return $tester;
    }

    /**
     * @return string[]
     */
    private function rulesFor(string $subject): array
    {
        $rules = [];
        foreach (self::$rows as $row) {
            if ($row['subject'] === $subject) {
                $rules[] = $row['rule'];
            }
        }

        return $rules;
    }
}
