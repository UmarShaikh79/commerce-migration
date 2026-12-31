<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Component;

use CommerceMigration\Data\Component\Component;
use CommerceMigration\Data\Verify\CheckResult;
use CommerceMigration\Exception\VerifyException;
use CommerceMigration\ResourceModel\Store\StoreDatabase;

/**
 * Which features hold data, and which of those still stop go-live.
 */
class ComponentCheck
{
    private const FINISHED = ['built', 'verified'];

    /**
     * @param Component[] $components
     * @param StoreDatabase $database
     * @param array<string, array<string, string>> $accepted Component id => who and why.
     * @return CheckResult[] One for each component that holds data.
     */
    public function execute(array $components, StoreDatabase $database, array $accepted): array
    {
        $results = [];
        foreach ($components as $component) {
            $rows = $this->rows($component, $database);
            if ($rows === 0) {
                continue;
            }

            if (!$this->isUsed($component, $database)) {
                $result = new CheckResult();
                $result->setName($component->getId());
                $results[] = $result->setSummary("$rows rows kept, the store does not use the feature");
                continue;
            }

            $results[] = $this->result($component, $rows, $accepted[$component->getId()] ?? []);
        }

        return $results;
    }

    private function rows(Component $component, StoreDatabase $database): int
    {
        $rows = 0;
        foreach ($component->getTables() as $pattern) {
            if (str_contains($pattern, 'gws_')) {
                $rows += $database->restrictedRoleCount();
                continue;
            }

            foreach ($database->tablesMatching($pattern) as $table) {
                $rows += $database->rowCount($table);
            }
        }

        return $rows;
    }

    private function isUsed(Component $component, StoreDatabase $database): bool
    {
        if ($component->getUsedWhen() === []) {
            return true;
        }

        foreach ($component->getUsedWhen() as $sign) {
            if ($this->matches($sign, $database)) {
                return true;
            }
        }

        return false;
    }

    private function matches(array $sign, StoreDatabase $database): bool
    {
        if (isset($sign['setting'])) {
            return $database->isSettingOn($sign['setting']);
        }

        if (isset($sign['customer_attributes'])) {
            return $database->customerAttributeCount() > 0;
        }

        if (!isset($sign['table'])) {
            throw new VerifyException('A used_when entry needs a table, a setting or customer_attributes.');
        }

        $equals = isset($sign['equals']) ? (string) $sign['equals'] : null;

        return $database->usedRows($sign['table'], $sign['column'] ?? '', $equals) > 0;
    }

    private function result(Component $component, int $rows, array $acceptance): CheckResult
    {
        $result = new CheckResult();
        $result->setName($component->getId());
        if (in_array($component->getStatus(), self::FINISHED, true)) {
            return $result->setSummary("$rows rows, rebuilt");
        }

        if (!$component->isBlocker()) {
            return $result->setSummary("$rows rows kept, feature not rebuilt, does not stop go-live");
        }

        if ($acceptance !== []) {
            $result->setSummary("$rows rows kept, accepted by {$acceptance['by']}");

            return $result->setAccepted([$acceptance['reason']]);
        }

        $result->setSummary("$rows rows kept, feature not rebuilt");

        return $result->setFailures([$component->getId() . " holds $rows rows and is not rebuilt"]);
    }
}
