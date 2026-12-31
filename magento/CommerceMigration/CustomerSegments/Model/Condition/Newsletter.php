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
 * Whether the customer takes the newsletter.
 */
class Newsletter extends AbstractCondition implements SegmentConditionInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Customer\\Newsletter';

    /** @var mixed */
    protected $_inputType = 'select';

    /**
     * Choices of the value.
     *
     * @return $this
     */
    public function loadValueOptions()
    {
        $this->setValueOption(['1' => __('subscribed'), '0' => __('not subscribed')]);

        return $this;
    }

    /**
     * Kind of form field.
     *
     * @return string
     */
    public function getValueElementType()
    {
        return 'select';
    }

    /**
     * The row of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->sentence('Customer is %2 to newsletter.');
    }

    /**
     * Is it met.
     *
     * @param Subject $subject
     * @return bool
     */
    public function isMet(Subject $subject): bool
    {
        if (!$subject->getCustomerId()) {
            return false;
        }

        return $this->facts->isSubscribed($subject) === ((int) $this->getValue() === 1);
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        return ['customer_save_commit_after', 'newsletter_subscriber_save_commit_after'];
    }
}
