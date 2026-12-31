<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Assess;

use CommerceMigration\Data\Assess\AssessFinding;

/**
 * Turns a finding into a row of the JSON report.
 */
class FindingRowMapper
{
    /**
     * @param AssessFinding $finding
     * @return array<string, mixed>
     */
    public function map(AssessFinding $finding): array
    {
        return [
            'rule' => $finding->getRuleId(),
            'class' => $finding->getFindingClass(),
            'subject' => $finding->getSubject(),
            'detail' => $finding->getDetail(),
            'locations' => $finding->getLocations(),
        ];
    }
}
