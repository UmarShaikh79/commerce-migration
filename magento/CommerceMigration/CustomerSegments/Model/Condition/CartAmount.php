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
 * A total of the cart.
 */
class CartAmount extends AbstractCondition implements SegmentConditionInterface
{
    public const TYPE = ConditionTypes::PREFIX . 'Shoppingcart\\Amount';

    /** Total to its column, and whether it is a sum over the cart's addresses. */
    private const COLUMNS = [
        'subtotal' => ['base_subtotal', false],
        'grand_total' => ['base_grand_total', false],
        'tax' => ['base_tax_amount', true],
        'shipping' => ['base_shipping_amount', true],
        'store_credit' => ['base_customer_bal_amount_used', false],
        'gift_card' => ['base_gift_cards_amount_used', false],
    ];

    /** @var mixed */
    protected $_inputType = 'numeric';

    /**
     * Names of the totals.
     *
     * @return $this
     */
    public function loadAttributeOptions()
    {
        $this->setAttributeOption([
            'subtotal' => __('Subtotal'),
            'grand_total' => __('Grand Total'),
            'tax' => __('Tax'),
            'shipping' => __('Shipping'),
            'store_credit' => __('Store Credit'),
            'gift_card' => __('Gift Card'),
        ]);

        return $this;
    }

    /**
     * Is it met.
     *
     * @param Subject $subject
     * @return bool
     */
    public function isMet(Subject $subject): bool
    {
        [$column, $summed] = self::COLUMNS[$this->getAttribute()] ?? ['', false];

        return $column !== '' && $this->facts->cartHas(
            $subject,
            $column,
            $summed,
            (string) $this->getOperator(),
            (string) $this->getValue()
        );
    }

    /**
     * The row of the builder.
     *
     * @return string
     */
    public function asHtml()
    {
        return $this->getTypeElementHtml() . __(
            'Shopping Cart %1 Amount %2 %3',
            $this->getAttributeElementHtml(),
            $this->getOperatorElementHtml(),
            $this->getValueElementHtml()
        ) . $this->getRemoveLinkHtml();
    }

    /**
     * Events that may change the answer.
     *
     * @return string[]
     */
    public function getEvents(): array
    {
        return ['sales_quote_save_commit_after', 'checkout_cart_save_after', 'sales_quote_collect_totals_after'];
    }
}
