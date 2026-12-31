<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Test\Unit\Service\Upgrade;

use CommerceMigration\ResourceModel\Convert\ConvertDatabase;
use CommerceMigration\Service\Upgrade\Module\CompanyModule;
use CommerceMigration\Service\Upgrade\Module\CompanySettingsLoader;
use PHPUnit\Framework\TestCase;

/**
 * The module goes only where there are companies.
 */
final class CompanyModuleTest extends TestCase
{
    public function testNotNeededWithoutCompanies(): void
    {
        $database = $this->createStub(ConvertDatabase::class);
        $database->method('countCompanies')->willReturn(0);

        self::assertSame('', $this->module()->reason($database));
    }

    public function testNeededWithCompanies(): void
    {
        $database = $this->createStub(ConvertDatabase::class);
        $database->method('countCompanies')->willReturn(12);

        self::assertSame('12 companies', $this->module()->reason($database));
    }

    public function testStopsUntilTheProjectDecides(): void
    {
        $problems = $this->module()->problems($this->store(), sys_get_temp_dir() . '/no-such-project');

        self::assertCount(2, $problems);
        self::assertStringContainsString('status 7 (4 companies)', $problems[0]);
        self::assertStringContainsString('3 company users', $problems[1]);
    }

    public function testDecidedProjectPassesAndGetsItsSettings(): void
    {
        $project = sys_get_temp_dir() . '/company-' . bin2hex(random_bytes(4));
        mkdir($project . '/migration', 0700, true);
        file_put_contents(
            $project . '/migration/company.yaml',
            "statuses:\n  7: {label: Own, can_login: true, can_order: false}\nrole_for_members_without_one: ''\n"
        );

        self::assertSame([], $this->module()->problems($this->store(), $project));
        self::assertStringContainsString('"label":"Own"', implode('', $this->module()->settings($project)));
    }

    public function testReportsWhatTheModuleDoesNotUse(): void
    {
        $database = $this->createStub(ConvertDatabase::class);
        $database->method('tablesStartingWith')->willReturn(['company_team', 'company_extra']);
        $database->method('columns')->willReturn(['team_id' => [], 'colour' => []]);
        $notes = $this->module()->notes($database, dirname(__DIR__, 4) . '/magento');

        self::assertStringContainsString('colour', $notes[0]);
        self::assertStringContainsString('company_extra', $notes[1]);
    }

    private function module(): CompanyModule
    {
        return new CompanyModule(new CompanySettingsLoader());
    }

    private function store(): ConvertDatabase
    {
        $database = $this->createStub(ConvertDatabase::class);
        $database->method('companyStatuses')->willReturn([1 => 10, 7 => 4]);
        $database->method('countMembersWithoutRole')->willReturn(3);

        return $database;
    }
}
