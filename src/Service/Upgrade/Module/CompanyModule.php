<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade\Module;

use CommerceMigration\Data\Handover\Question;
use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * Company accounts are not part of Open Source. A store that has companies needs them.
 */
class CompanyModule implements CompatibilityModuleInterface, WebsiteSettingsInterface, HandoverInterface
{
    /** The statuses the module knows without being told: pending, active, rejected, blocked. */
    private const STANDARD_STATUSES = [0, 1, 2, 3];

    private const SETTINGS = 'commerce_migration_company/settings/';

    /** @var \CommerceMigration\Service\Upgrade\Module\CompanySettingsLoader */
    private CompanySettingsLoader $loader;

    /**
     * Takes what the class works with.
     */
    public function __construct(CompanySettingsLoader $loader)
    {
        $this->loader = $loader;
    }

    /**
     * @return string
     */
    public function path(): string
    {
        return 'CommerceMigration/Company';
    }

    /**
     * @param ConvertDatabase $database
     * @return string
     */
    public function reason(ConvertDatabase $database): string
    {
        $companies = $database->countCompanies();
        if ($companies === 0) {
            return '';
        }

        return $companies . ' companies';
    }

    /**
     * @param ConvertDatabase $database
     * @param string $projectDir
     * @return string[]
     */
    public function problems(ConvertDatabase $database, string $projectDir): array
    {
        $settings = $this->loader->load($projectDir);
        $known = [...self::STANDARD_STATUSES, ...array_keys($settings->getStatuses())];
        $problems = [];
        foreach ($database->companyStatuses() as $status => $companies) {
            if (!in_array($status, $known, true)) {
                $problems[] = "Company status $status ($companies companies) is not declared under statuses.";
            }
        }

        foreach (array_diff(array_keys($settings->getWebsiteStatuses()), array_keys($database->websiteIds())) as $code) {
            $problems[] = "The store has no website $code, named under websites.";
        }

        $members = $database->countMembersWithoutRole();
        if ($members > 0 && $settings->getFallbackRole() === null) {
            $problems[] = "$members company users have no role. Set role_for_members_without_one to a role"
                . " name, or to '' to allow them nothing.";
        }

        return $problems;
    }

    /**
     * @param ConvertDatabase $database
     * @param string $projectDir
     * @return Question[]
     */
    public function questions(ConvertDatabase $database, string $projectDir): array
    {
        $settings = $this->loader->load($projectDir);
        $known = [...self::STANDARD_STATUSES, ...array_keys($settings->getStatuses())];
        $questions = [];
        foreach ($database->companyStatuses() as $status => $companies) {
            if (in_array($status, $known, true)) {
                continue;
            }

            $questions[] = (new Question())
                ->setId('company.status.' . $status)
                ->setFound('A company status that is not declared')
                ->setFacts(['status' => (int) $status, 'companies' => (int) $companies])
                ->setAnswerGoesTo(CompanySettingsLoader::FILE);
        }

        if ($database->countMembersWithoutRole() > 0 && $settings->getFallbackRole() === null) {
            $questions[] = (new Question())
                ->setId('company.fallback_role')
                ->setFound('Company users have no role and no role is named for them')
                ->setFacts(['users' => $database->countMembersWithoutRole()])
                ->setAnswerGoesTo(CompanySettingsLoader::FILE);
        }

        return $questions;
    }

    /**
     * @param ConvertDatabase $database
     * @param string $modulesDir
     * @return string[]
     */
    public function notes(ConvertDatabase $database, string $modulesDir): array
    {
        $declared = $this->declaredColumns($modulesDir);
        $notes = [];
        foreach ($database->tablesStartingWith('company') as $table) {
            if (!isset($declared[$table])) {
                $notes[] = "The company module does not use the table $table.";
                continue;
            }

            $extra = array_diff(array_keys($database->columns($table)), $declared[$table]);
            if ($extra !== []) {
                $notes[] = "The company module does not use these columns of $table: " . implode(', ', $extra);
            }
        }

        return $notes;
    }

    /**
     * @param string $projectDir
     * @return array<string, string>
     */
    public function settings(string $projectDir): array
    {
        $settings = $this->loader->load($projectDir);

        return [
            self::SETTINGS . 'statuses' => (string) json_encode($settings->getStatuses(), JSON_FORCE_OBJECT),
            self::SETTINGS . 'fallback_role' => (string) $settings->getFallbackRole(),
        ];
    }

    /**
     * @param string $projectDir
     * @return array<string, array<string, string>>
     */
    public function websiteSettings(string $projectDir): array
    {
        $result = [];
        foreach ($this->loader->load($projectDir)->getWebsiteStatuses() as $code => $statuses) {
            $result[$code] = [self::SETTINGS . 'statuses' => (string) json_encode($statuses, JSON_FORCE_OBJECT)];
        }

        return $result;
    }

    /**
     * @return array<string, string[]> Table => columns the module declares.
     */
    private function declaredColumns(string $modulesDir): array
    {
        $xml = simplexml_load_file($modulesDir . '/' . $this->path() . '/etc/db_schema.xml');
        $declared = [];
        foreach ($xml->table as $table) {
            foreach ($table->column as $column) {
                $declared[(string) $table['name']][] = (string) $column['name'];
            }
        }

        return $declared;
    }
}
