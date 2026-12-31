<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\Condition;

use CommerceMigration\CustomerSegments\Data\Subject;
use CommerceMigration\CustomerSegments\Model\ConditionTypes;

/**
 * Store credit of the customer in the website.
 */
class StoreCreditAmount extends AbstractCondition implements SegmentConditionInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Customer\\Storecredit';

    /** @var mixed */
    protected $_inputType = 'numeric';

    /**
     * The row of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->sentence('Customer Store Credit Amount %1 %2');
    }

    /**
     * Is it met.
     *
     * @param Subject $subject
     * @return bool
     */
    public function isMet(Subject $subject): bool
    {
        return $subject->getCustomerId() > 0
            && $this->facts->hasCredit($subject, (string) $this->getOperator(), (string) $this->getValue());
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        return ['customer_balance_save_commit_after'];
    }
}
