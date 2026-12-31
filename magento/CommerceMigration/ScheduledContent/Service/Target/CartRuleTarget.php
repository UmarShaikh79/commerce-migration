<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service\Target;

use CommerceMigration\ScheduledContent\Data\Field;
use Magento\Framework\Model\AbstractModel;
use Magento\SalesRule\Model\RuleFactory;

/**
 * Scheduled changes to cart price rules.
 */
class CartRuleTarget extends ModelTarget
{
    /** @var RuleFactory */
    private RuleFactory $rules;

    /**
     * Constructor.
     *
     * @param RuleFactory $rules
     */
    public function __construct(RuleFactory $rules)
    {
        $this->rules = $rules;
    }

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return (string) __('Cart Price Rule');
    }

    /**
     * @inheritDoc
     */
    public function referenceHint(): string
    {
        return (string) __('Rule ID');
    }

    /**
     * @inheritDoc
     */
    public function fields(): array
    {
        return [
            'is_active' => $this->yesNo('is_active', (string) __('Active')),
            'discount_amount' => new Field('discount_amount', (string) __('Discount Amount'), 'number', [], true),
            'simple_action' => new Field('simple_action', (string) __('Apply'), 'select', [
                ['value' => 'by_percent', 'label' => (string) __('Percent of product price discount')],
                ['value' => 'by_fixed', 'label' => (string) __('Fixed amount discount')],
                ['value' => 'cart_fixed', 'label' => (string) __('Fixed amount discount for whole cart')],
                ['value' => 'buy_x_get_y', 'label' => (string) __('Buy X get Y free')],
            ], true),
            'discount_qty' => new Field('discount_qty', (string) __('Maximum Qty Discount is Applied To'), 'number'),
            'discount_step' => new Field('discount_step', (string) __('Discount Qty Step (Buy X)'), 'number'),
            'name' => new Field('name', (string) __('Rule Name'), 'text', [], true),
            'description' => new Field('description', (string) __('Description'), 'textarea'),
            'stop_rules_processing' => $this->yesNo('stop_rules_processing', (string) __('Discard subsequent rules')),
            'sort_order' => new Field('sort_order', (string) __('Priority'), 'number'),
            'uses_per_coupon' => new Field('uses_per_coupon', (string) __('Uses per Coupon'), 'number'),
        ];
    }

    /**
     * @inheritDoc
     */
    protected function create(): AbstractModel
    {
        return $this->rules->create();
    }
}
