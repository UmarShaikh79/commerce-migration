<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Service;

use CommerceMigration\CustomerSegments\Service\VisitorSegments;
use CommerceMigration\TargetRules\Model\ResourceModel\ActionSql;
use CommerceMigration\TargetRules\Model\ResourceModel\Rule as RuleResource;
use CommerceMigration\TargetRules\Model\ResourceModel\Targets;
use CommerceMigration\TargetRules\Model\Rule;
use CommerceMigration\TargetRules\Model\RuleFactory;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Catalog\Model\Product;
use Magento\Customer\Model\Session;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The products the rules offer next to one product, for the current visitor.
 */
class RuleProducts
{
    /** Extra products collected so that the list stays full after products are taken out. */
    private const SPARE = 20;

    /** @var RuleResource */
    private RuleResource $rules;

    /** @var RuleFactory */
    private RuleFactory $ruleFactory;

    /** @var ActionSql */
    private ActionSql $actionSql;

    /** @var Targets */
    private Targets $targets;

    /** @var VisitorSegments */
    private VisitorSegments $segments;

    /** @var ProductRepositoryInterface */
    private ProductRepositoryInterface $products;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var Session */
    private Session $session;

    /** @var TimezoneInterface */
    private TimezoneInterface $timezone;

    /** @var Rule[] */
    private array $loaded = [];

    /**
     * Constructor.
     *
     * @param RuleResource $rules
     * @param RuleFactory $ruleFactory
     * @param ActionSql $actionSql
     * @param Targets $targets
     * @param VisitorSegments $segments
     * @param ProductRepositoryInterface $products
     * @param StoreManagerInterface $storeManager
     * @param Session $session
     * @param TimezoneInterface $timezone
     */
    public function __construct(
        RuleResource $rules,
        RuleFactory $ruleFactory,
        ActionSql $actionSql,
        Targets $targets,
        VisitorSegments $segments,
        ProductRepositoryInterface $products,
        StoreManagerInterface $storeManager,
        Session $session,
        TimezoneInterface $timezone
    ) {
        $this->rules = $rules;
        $this->ruleFactory = $ruleFactory;
        $this->actionSql = $actionSql;
        $this->targets = $targets;
        $this->segments = $segments;
        $this->products = $products;
        $this->storeManager = $storeManager;
        $this->session = $session;
        $this->timezone = $timezone;
    }

    /**
     * Product ids with the priority of the rule that offered them.
     *
     * @param int $productId The product being shown
     * @param int $type
     * @param int $limit How many the list can hold
     * @param int[] $excluded
     * @return int[] id => priority
     */
    public function find(int $productId, int $type, int $limit, array $excluded): array
    {
        $found = [];
        foreach (array_merge([0], $this->segments->get()) as $segmentId) {
            foreach ($this->forSegment($productId, $type, (int) $segmentId, $limit) as $id => $priority) {
                $found[$id] = max($priority, $found[$id] ?? $priority);
            }
        }

        return array_diff_key($found, array_flip($excluded));
    }

    /**
     * What the rules of one segment offer.
     *
     * @param int $productId
     * @param int $type
     * @param int $segmentId
     * @param int $limit
     * @return int[]
     */
    private function forSegment(int $productId, int $type, int $segmentId, int $limit): array
    {
        $ids = $this->rules->activeIds($type, $segmentId);
        if ($ids === []) {
            return [];
        }

        $storeId = (int) $this->storeManager->getStore()->getId();
        // Conditions are tested on the values of all stores; the offer uses the values of this store.
        $matched = $this->products->getById($productId, false, 0);
        $source = $this->products->getById($productId, false, $storeId);
        $found = [];
        foreach ($ids as $ruleId) {
            if (count($found) >= $limit + self::SPARE) {
                break;
            }

            $rule = $this->rule($ruleId);
            if (!$this->applies($rule, $matched)) {
                continue;
            }

            $condition = $this->actionSql->group($rule->getActions(), $source, $this->categories($rule), $storeId);
            $offered = $this->targets->find(
                $condition,
                $storeId,
                (int) $this->session->getCustomerGroupId(),
                [$productId, ...array_keys($found)],
                $rule->getPositions()
            );
            $found += array_fill_keys($offered, (int) $rule->getData('sort_order'));
        }

        return $found;
    }

    /**
     * Whether a rule is within its dates and its conditions match the product.
     *
     * @param Rule $rule
     * @param Product $product
     * @return bool
     */
    private function applies(Rule $rule, Product $product): bool
    {
        if (!$this->timezone->isScopeDateInInterval(null, $rule->getData('from_date'), $rule->getData('to_date'))) {
            return false;
        }

        return (bool) $rule->getConditions()->validate($product);
    }

    /**
     * The categories named first in the rule's own conditions.
     *
     * @param Rule $rule
     * @return string
     */
    private function categories(Rule $rule): string
    {
        foreach ((array) $rule->getConditions()->getConditions() as $condition) {
            if ($condition->getAttribute() === 'category_ids') {
                return (string) $condition->getValue();
            }
        }

        return '';
    }

    /**
     * A rule, loaded once.
     *
     * @param int $ruleId
     * @return Rule
     */
    private function rule(int $ruleId): Rule
    {
        if (!isset($this->loaded[$ruleId])) {
            $rule = $this->ruleFactory->create();
            $this->rules->load($rule, $ruleId);
            $this->loaded[$ruleId] = $rule;
        }

        return $this->loaded[$ruleId];
    }
}
