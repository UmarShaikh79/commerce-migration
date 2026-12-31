<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Mapper;

use CommerceMigration\PurchaseOrder\Data\RuleEdit;

/**
 * Reads the rule form and writes conditions in the Commerce format.
 */
class RuleMapper
{
    private const COMBINE = \Magento\PurchaseOrderRule\Model\Rule\Condition\Combine::class;
    private const ADDRESS = \Magento\PurchaseOrderRule\Model\Rule\Condition\Address::class;
    private const SKUS = \Magento\PurchaseOrderRule\Model\Rule\Condition\NumberOfSkus::class;

    /**
     * From request.
     *
     * @param array<string,mixed> $post
     * @return RuleEdit
     */
    public function fromRequest(array $post): RuleEdit
    {
        $everyRole = (string) ($post['applies_to_all'] ?? '1') === '1';

        return new RuleEdit(
            trim((string) ($post['name'] ?? '')),
            trim((string) ($post['description'] ?? '')),
            !empty($post['is_active']),
            (string) ($post['attribute'] ?? ''),
            (string) ($post['operator'] ?? ''),
            is_numeric($post['value'] ?? null) ? (float) $post['value'] : -1.0,
            array_values(array_map('strval', (array) ($post['approvers'] ?? []))),
            $everyRole ? [] : array_values(array_map('intval', (array) ($post['applies_to'] ?? [])))
        );
    }

    /**
     * The stored form of one condition. The type names are data that Commerce wrote and reads.
     *
     * @param RuleEdit $edit
     * @param string $currency
     * @return array<string, mixed>
     */
    public function condition(RuleEdit $edit, string $currency): array
    {
        $isCount = $edit->getAttribute() === 'number_of_skus';
        $condition = [
            'type' => $isCount ? self::SKUS : self::ADDRESS,
            'attribute' => $edit->getAttribute(),
            'operator' => $edit->getOperator(),
            'value' => (string) $edit->getValue(),
            'is_value_processed' => false,
        ];
        if (!$isCount) {
            $condition['currency_code'] = $currency;
        }

        return [
            'type' => self::COMBINE,
            'attribute' => null,
            'operator' => null,
            'value' => '1',
            'is_value_processed' => null,
            'aggregator' => 'all',
            'conditions' => [$condition],
        ];
    }
}
