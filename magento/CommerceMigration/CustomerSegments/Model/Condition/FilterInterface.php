<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\Condition;

use CommerceMigration\CustomerSegments\Data\Subject;

/**
 * A condition that narrows the rows its parent looks at.
 */
interface FilterInterface extends EventSourceInterface
{
    /**
     * SQL filter on the parent's rows, or null when the condition says nothing.
     *
     * @param Subject $subject
     * @param string $dateField
     * @return string|null
     */
    public function getFilter(Subject $subject, string $dateField): ?string;
}
