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
 * A condition that answers for itself.
 */
interface SegmentConditionInterface extends EventSourceInterface
{
    /**
     * Does the customer or visitor meet it.
     *
     * @param Subject $subject
     * @return bool
     */
    public function isMet(Subject $subject): bool;
}
