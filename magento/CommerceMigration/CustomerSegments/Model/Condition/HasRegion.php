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
 * The address names a state or province.
 */
class HasRegion extends AbstractCondition implements FilterInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Customer\\Address\\Region';

    /** @var mixed */
    protected $_inputType = 'select';

    /**
     * Choices of the value.
     *
     * @return $this
     */
    public function loadValueOptions()
    {
        $this->setValueOption(['1' => __('has'), '0' => __('does not have')]);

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
        return $this->sentence('If Customer Address %2 State/Province specified');
    }

    /**
     * The filter.
     *
     * @param Subject $subject
     * @param string $dateField
     * @return string|null
     */
    public function getFilter(Subject $subject, string $dateField): ?string
    {
        return (int) $this->getValue() === 1 ? 'address.region IS NOT NULL' : 'address.region IS NULL';
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        return ['customer_address_save_commit_after', 'customer_address_delete_commit_after'];
    }
}
