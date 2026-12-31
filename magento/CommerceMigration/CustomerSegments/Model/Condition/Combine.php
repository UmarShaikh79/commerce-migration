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
use CommerceMigration\CustomerSegments\Model\ResourceModel\Facts;
use Magento\Rule\Model\Condition\Context;

/**
 * "All or any of these conditions are true or false".
 */
class Combine extends AbstractCombine implements SegmentConditionInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Combine';

    /** @var Menu */
    private Menu $menu;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Facts $facts
     * @param Menu $menu
     * @param array $data
     */
    public function __construct(Context $context, Facts $facts, Menu $menu, array $data = [])
    {
        $this->menu = $menu;
        parent::__construct($context, $facts, $data);
    }

    /**
     * What can be added inside.
     *
     * @return array
     */
    public function getNewChildSelectOptions()
    {
        return array_merge(parent::getNewChildSelectOptions(), $this->menu->get());
    }

    /**
     * Is the group met.
     *
     * @param Subject $subject
     * @return bool
     */
    public function isMet(Subject $subject): bool
    {
        $all = $this->getAggregator() !== 'any';
        $wanted = (string) $this->getValue() !== '0';
        foreach ((array) $this->getConditions() as $condition) {
            // A condition that cannot be read fails the group under "all" and is passed over under "any".
            $met = $condition instanceof SegmentConditionInterface && $condition->isMet($subject) === $wanted;
            if ($met !== $all) {
                return $met;
            }
        }

        return $all;
    }
}
