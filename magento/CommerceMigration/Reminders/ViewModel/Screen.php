<?php
/**
 * @package CommerceMigration_Reminders
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Reminders\ViewModel;

use CommerceMigration\Reminders\Model\Condition;
use CommerceMigration\Reminders\Model\ResourceModel\Rules;
use Magento\Framework\View\Element\Block\ArgumentInterface;

/**
 * What the screen shows.
 */
class Screen implements ArgumentInterface
{
    /** @var \CommerceMigration\Reminders\Model\ResourceModel\Rules */
    private Rules $rules;

    /** @var \CommerceMigration\Reminders\Model\Condition */
    private Condition $condition;

    /**
     * Constructor.
     *
     * @param Rules $rules
     * @param Condition $condition
     */
    public function __construct(
        Rules $rules,
        Condition $condition
    ) {
        $this->rules = $rules;
        $this->condition = $condition;
    }

    /**
     * Get rules.
     *
     * @return array<int, array<string, mixed>> Each with what it waits for, when we can run it.
     */
    public function getRules(): array
    {
        $rules = $this->rules->all();
        foreach ($rules as &$rule) {
            $tree = $this->condition->read((string) $rule['conditions_serialized']);
            $rule['waits'] = $tree === null ? '' : $this->condition->describe($tree);
        }

        return $rules;
    }

    /**
     * @return array Cart price rules a coupon can come from, by number.
     */
    public function getCouponRules(): array
    {
        return $this->rules->couponRules();
    }
}
