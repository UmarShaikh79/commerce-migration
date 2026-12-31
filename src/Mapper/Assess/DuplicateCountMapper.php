<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Assess;

use CommerceMigration\Data\Assess\DuplicateCount;

/**
 * Turns a count row into a DuplicateCount.
 */
class DuplicateCountMapper
{
    /**
     * @param array<string, mixed> $row
     * @return DuplicateCount
     */
    public function map(array $row): DuplicateCount
    {
        $count = new DuplicateCount();
        $count->setKeys((int) ($row['duplicated'] ?? 0));
        $count->setExtraRows((int) ($row['extra_rows'] ?? 0));

        return $count;
    }
}
