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
 * Only rows of the last so many days.
 */
class Uptodate extends AbstractCondition implements FilterInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Uptodate';

    /** @var mixed */
    protected $_inputType = 'numeric';

    /**
     * The operators compare dates, so they read the other way round in days.
     *
     * @return array
     */
    public function getDefaultOperatorInputByType()
    {
        $types = parent::getDefaultOperatorInputByType();
        $types['numeric'] = ['>=', '<=', '>', '<'];

        return $types;
    }

    /**
     * Operator labels.
     *
     * @return array
     */
    public function getDefaultOperatorOptions()
    {
        return [
            '<=' => __('equals or greater than'),
            '>=' => __('equals or less than'),
            '<' => __('greater than'),
            '>' => __('less than'),
        ];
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
        $days = $this->getValue();
        if (!$dateField) {
            return null;
        }

        if (!$days) {
            return null;
        }

        if (!is_numeric($days)) {
            return null;
        }

        $limit = date('Y-m-d', strtotime('now -' . (int) $days . ' days'));

        return $this->facts->condition($dateField, (string) $this->getOperator(), $limit);
    }

    /**
     * The row of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->sentence('Period %1 %2 Days Up To Date');
    }

    /**
     * No events of its own.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        return [];
    }
}
