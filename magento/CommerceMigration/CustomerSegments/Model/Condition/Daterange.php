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
 * Only rows inside, or outside, two dates.
 */
class Daterange extends AbstractCondition implements FilterInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Daterange';

    /** @var mixed */
    protected $_inputType = 'select';

    /**
     * The filter. The value reads "2026-01-01...2026-01-31".
     *
     * @param Subject $subject
     * @param string $dateField
     * @return string|null
     */
    public function getFilter(Subject $subject, string $dateField): ?string
    {
        $pattern = '/^(\d{4}-\d{2}-\d{2})\.\.\.(\d{4}-\d{2}-\d{2})$/';
        if (!$dateField) {
            return null;
        }

        if (!preg_match($pattern, (string) $this->getValue(), $m)) {
            return null;
        }

        $from = $this->facts->condition($dateField, '>=', $m[1] . ' 00:00:00');
        $to = $this->facts->condition($dateField, '<=', $m[2] . ' 23:59:59');

        return $this->getOperator() === '!=' ? "NOT ($from AND $to)" : "$from AND $to";
    }

    /**
     * The row of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->sentence('Date Range %1 within %2 (year-month-day...year-month-day)');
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
