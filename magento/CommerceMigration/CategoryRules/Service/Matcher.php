<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Service;

use CommerceMigration\CategoryRules\Exception\RuleException;
use Magento\Catalog\Model\ResourceModel\Product\CollectionFactory;
use Magento\Eav\Model\Config as EavConfig;

/**
 * Which products meet a list of conditions.
 */
class Matcher
{
    /** @var \Magento\Catalog\Model\ResourceModel\Product\CollectionFactory */
    private CollectionFactory $collections;

    /** @var \Magento\Eav\Model\Config */
    private EavConfig $eav;

    /**
     * Constructor.
     *
     * @param CollectionFactory $collections
     * @param EavConfig $eav
     */
    public function __construct(
        CollectionFactory $collections,
        EavConfig $eav
    ) {
        $this->collections = $collections;
        $this->eav = $eav;
    }

    /**
     * Match the matcher.
     *
     * @param array<int,array{attribute:string,operator:string,value:string,logic:string}> $conditions
     * @return int[] Product ids.
     * @throws RuleException
     */
    public function match(array $conditions): array
    {
        $result = [];
        $join = null;
        foreach ($conditions as $condition) {
            $ids = $this->ids($condition);
            $result = $this->combine($result, $ids, $join);
            $join = $condition['logic'];
        }

        return array_values($result);
    }

    /**
     * Combine the matcher.
     *
     * @param int[] $result
     * @param int[] $ids
     * @param string|null $join Null for the first condition.
     * @return int[]
     */
    private function combine(array $result, array $ids, ?string $join): array
    {
        if ($join === null) {
            return $ids;
        }

        return $join === 'AND' ? array_intersect($result, $ids) : array_unique(array_merge($result, $ids));
    }

    /**
     * Ids the matcher.
     *
     * @param array{attribute:string,operator:string,value:string,logic:string} $condition
     * @return int[]
     * @throws RuleException
     */
    private function ids(array $condition): array
    {
        $code = $condition['attribute'];
        $attribute = $this->eav->getAttribute('catalog_product', $code);
        if (!$attribute->getId()) {
            throw new RuleException(__('There is no product attribute "%1".', $code));
        }

        $operator = $condition['operator'];
        $value = $operator === 'like' ? '%' . $condition['value'] . '%' : $condition['value'];
        $collection = $this->collections->create();

        if (!$this->hasChoices($attribute)) {
            $collection->addAttributeToFilter($code, [$operator => $value]);

            return array_map('intval', $collection->getAllIds());
        }

        $options = $this->options($attribute->getSource()->getAllOptions(), $condition);
        if ($options === []) {
            return [];
        }

        $filters = array_map(static fn ($option) => ['attribute' => $code, 'finset' => $option], $options);
        $collection->addAttributeToFilter($filters);

        return array_map('intval', $collection->getAllIds());
    }

    /**
     * Options are chosen by their label.
     *
     * @param array<int,array<string,mixed>> $options
     * @param array{attribute:string,operator:string,value:string,logic:string} $condition
     * @return string[] Option ids.
     */
    private function options(array $options, array $condition): array
    {
        $wanted = mb_strtolower(trim($condition['value']));
        $found = [];
        foreach ($options as $option) {
            $label = mb_strtolower((string) $option['label']);
            $equal = $label === $wanted;
            $hit = $condition['operator'] === 'like' ? $wanted !== '' && str_contains($label, $wanted) : $equal;
            if ($condition['operator'] === 'neq') {
                $hit = !$equal;
            }

            if (!$hit) {
                continue;
            }

            if ((string) $option['value'] === '') {
                continue;
            }

            $found[] = (string) $option['value'];
        }

        return $found;
    }

    /**
     * Are the values picked from a list of options.
     *
     * @param \Magento\Eav\Model\Entity\Attribute\AbstractAttribute $attribute
     * @return bool
     */
    private function hasChoices(\Magento\Eav\Model\Entity\Attribute\AbstractAttribute $attribute): bool
    {
        if (!$attribute->usesSource()) {
            return false;
        }

        return $attribute->getFrontendInput() !== 'boolean';
    }
}
