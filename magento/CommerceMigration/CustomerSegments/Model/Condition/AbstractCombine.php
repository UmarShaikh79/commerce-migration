<?php
/**
 * @package CommerceMigration_CustomerSegments
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerSegments\Model\Condition;

use CommerceMigration\CustomerSegments\Data\Subject;
use CommerceMigration\CustomerSegments\Model\ResourceModel\Facts;
use Magento\Rule\Model\Condition\Context;

/**
 * Base of the conditions that hold other conditions.
 */
abstract class AbstractCombine extends \Magento\Rule\Model\Condition\Combine
{
    public const TYPE = '';

    /** What a new group's value starts as. */
    protected const INITIAL_VALUE = true;

    /** @var Facts */
    protected Facts $facts;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Facts $facts
     * @param array $data
     */
    public function __construct(Context $context, Facts $facts, array $data = [])
    {
        $this->facts = $facts;
        parent::__construct($context, $data);
        $this->setType(static::TYPE);
        // The core group starts as "true": in a list of other choices a browser would then send the last one.
        $this->setValue(static::INITIAL_VALUE);
    }

    /**
     * The core group reads only "all or any" and "true or false": these groups carry more.
     *
     * @param array $arr
     * @param string $key
     * @return $this
     */
    public function loadArray($arr, $key = 'conditions')
    {
        foreach (['operator', 'attribute'] as $name) {
            if (isset($arr[$name])) {
                $this->setData($name, $arr[$name]);
            }
        }

        return parent::loadArray($arr, $key);
    }

    /**
     * Events of every condition inside.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        $events = [$this->getOwnEvents()];
        foreach ((array) $this->getConditions() as $condition) {
            if ($condition instanceof self) {
                $events[] = $condition->getEvents();
                continue;
            }

            if ($condition instanceof EventSourceInterface) {
                $events[] = $condition->getEvents();
            }
        }

        return array_values(array_unique(array_merge(...$events)));
    }

    /**
     * Events of the group itself.
     *
     * @return string[]
     */
    protected function getOwnEvents(): array
    {
        return [];
    }

    /**
     * The filters of the conditions inside, joined as the group says.
     *
     * @param Subject $subject
     * @param string $dateField
     * @return string
     */
    protected function filters(Subject $subject, string $dateField = ''): string
    {
        $filters = [];
        foreach ((array) $this->getConditions() as $condition) {
            if (!$condition instanceof FilterInterface) {
                // What cannot be read must never be counted as met.
                $filters[] = '(1 = 0)';
                continue;
            }

            $filter = $condition->getFilter($subject, $dateField);
            if ($filter !== null) {
                $filters[] = "($filter)";
            }
        }

        return implode($this->getAggregator() === 'any' ? ' OR ' : ' AND ', $filters);
    }

    /**
     * Menu entry of a condition.
     *
     * @param string $type
     * @param string $label
     * @return array
     */
    protected function option(string $type, string $label): array
    {
        return ['value' => $type, 'label' => __($label)];
    }
}
