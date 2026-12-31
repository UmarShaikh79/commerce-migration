<?php
/**
 * Commerce Migration.
 *
 * @package     CommerceMigration
 * @author      Muhammad Umar
 * @license     https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Service\Upgrade\Module;

use CommerceMigration\Data\Handover\Question;
use CommerceMigration\ResourceModel\Convert\ConvertDatabase;

/**
 * A module that needs answers from the project says which, for the hand-over record.
 */
interface HandoverInterface
{
    /**
     * @param ConvertDatabase $database
     * @param string $projectDir
     * @return Question[] What is still unanswered.
     */
    public function questions(ConvertDatabase $database, string $projectDir): array;
}
