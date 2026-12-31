<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Mapper\Assess;

use CommerceMigration\Data\Assess\VersionCounts;

/**
 * Turns the count row of a staged table into VersionCounts.
 */
class VersionCountsMapper
{
    /**
     * @param array<string, mixed> $row
     * @return VersionCounts
     */
    public function map(array $row): VersionCounts
    {
        $counts = new VersionCounts();
        $counts->setRows((int) $row['total_rows']);
        $counts->setIds((int) $row['ids']);
        $counts->setMismatched((int) $row['mismatched']);
        $counts->setNotLive((int) $row['not_live']);
        $counts->setMultipleLive((int) $row['multiple_live']);
        $counts->setNoneLive((int) $row['none_live']);
        $counts->setFuture((int) $row['future']);

        return $counts;
    }
}
