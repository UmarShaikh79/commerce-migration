<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\Exception\UpgradeException;
use CommerceMigration\Service\Upgrade\Module\CompanySettingsLoader;
use PHPUnit\Framework\TestCase;

/**
 * Statuses are declared once; a website changes only what differs there.
 */
class CompanySettingsLoaderTest extends TestCase
{
    private const DECLARED = "statuses:\n  10: {label: Example, can_login: true, can_order: false}\n";

    public function testAWebsiteChangesOneFlagAndKeepsTheRest(): void
    {
        $settings = $this->load(self::DECLARED . "websites:\n  second:\n    statuses:\n      10: {can_order: true}\n");

        self::assertFalse($settings->getStatuses()[10]['can_order']);
        self::assertSame(
            ['label' => 'Example', 'can_login' => true, 'can_order' => true],
            $settings->getWebsiteStatuses()['second'][10]
        );
    }

    public function testAWebsiteCannotAddAStatus(): void
    {
        $this->expectException(UpgradeException::class);
        $this->load(self::DECLARED . "websites:\n  second:\n    statuses:\n      11: {can_order: true}\n");
    }

    private function load(string $yaml): object
    {
        $project = sys_get_temp_dir() . '/' . uniqid('company', true);
        mkdir($project . '/migration', 0700, true);
        file_put_contents($project . '/' . CompanySettingsLoader::FILE, $yaml);
        try {
            return (new CompanySettingsLoader())->load($project);
        } finally {
            unlink($project . '/' . CompanySettingsLoader::FILE);
            rmdir($project . '/migration');
            rmdir($project);
        }
    }
}
