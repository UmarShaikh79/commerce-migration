<?php
/**
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Convert\Step;

use CommerceMigration\ResourceModel\Convert\PlannedUpdateTables;
use CommerceMigration\Service\Convert\Conversion;
use CommerceMigration\Service\Convert\PlannedUpdateReader;

/**
 * Updates still to come live only in row versions that are about to be removed, so they are written to the
 * tables of the scheduled changes module first.
 */
class KeepPlannedUpdates implements ConversionStepInterface
{
    private PlannedUpdateReader $reader;

    private PlannedUpdateTables $tables;

    /**
     * Constructor.
     */
    public function __construct(PlannedUpdateReader $reader, PlannedUpdateTables $tables)
    {
        $this->reader = $reader;
        $this->tables = $tables;
    }

    /**
     * Name of the step, as written in the run record.
     */
    public function name(): string
    {
        return 'planned updates';
    }

    /**
     * Writes one stored update per Commerce update still to start or still to end.
     */
    public function execute(Conversion $conversion): void
    {
        $updates = $this->reader->read($conversion);
        if ($updates === []) {
            return;
        }

        $this->tables->replace($conversion->database, $updates);
    }
}
