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
 * Quantity of products in the cart.
 */
class CartQuantity extends AbstractCondition implements SegmentConditionInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Shoppingcart\\Productsquantity';

    /** @var mixed */
    protected $_inputType = 'numeric';

    /**
     * The row of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->sentence('Shopping Cart Products Qty %1 %2');
    }

    /**
     * Is it met.
     *
     * @param Subject $subject
     * @return bool
     */
    public function isMet(Subject $subject): bool
    {
        $value = (string) $this->getValue();

        return $this->facts->cartHas($subject, 'items_qty', false, (string) $this->getOperator(), $value);
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        return ['sales_quote_save_commit_after', 'sales_quote_collect_totals_after'];
    }
}
