<?php
/**
 * @package CommerceMigration_ScheduledContent
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\ScheduledContent\Service\Target;

use CommerceMigration\ScheduledContent\Data\Field;
use Magento\CatalogRule\Model\Indexer\Rule\RuleProductProcessor;
use Magento\CatalogRule\Model\RuleFactory;
use Magento\Framework\Model\AbstractModel;

/**
 * Scheduled changes to catalog price rules.
 */
class CatalogRuleTarget extends ModelTarget
{
    /** @var RuleFactory */
    private RuleFactory $rules;

    /** @var RuleProductProcessor */
    private RuleProductProcessor $indexer;

    /**
     * Constructor.
     *
     * @param RuleFactory $rules
     * @param RuleProductProcessor $indexer
     */
    public function __construct(RuleFactory $rules, RuleProductProcessor $indexer)
    {
        $this->rules = $rules;
        $this->indexer = $indexer;
    }

    /**
     * @inheritDoc
     */
    public function label(): string
    {
        return (string) __('Catalog Price Rule');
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
                ['value' => 'by_percent', 'label' => (string) __('Percentage of original price')],
                ['value' => 'by_fixed', 'label' => (string) __('Fixed amount discount')],
                ['value' => 'to_percent', 'label' => (string) __('Adjust final price to this percentage')],
                ['value' => 'to_fixed', 'label' => (string) __('Adjust final price to discount value')],
            ], true),
            'name' => new Field('name', (string) __('Rule Name'), 'text', [], true),
            'description' => new Field('description', (string) __('Description'), 'textarea'),
            'stop_rules_processing' => $this->yesNo('stop_rules_processing', (string) __('Discard subsequent rules')),
            'sort_order' => new Field('sort_order', (string) __('Priority'), 'number'),
        ];
    }

    /**
     * @inheritDoc
     */
    public function write(int $entityId, array $values, int $storeId): void
    {
        parent::write($entityId, $values, $storeId);
        $this->indexer->markIndexerAsInvalid();
    }

    /**
     * @inheritDoc
     */
    protected function create(): AbstractModel
    {
        return $this->rules->create();
    }
}
