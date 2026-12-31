<?php
/**
 * @package CommerceMigration_CategoryRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryRules\Service;

use CommerceMigration\CategoryRules\Model\Conditions;
use CommerceMigration\CategoryRules\Model\ResourceModel\Rules;
use CommerceMigration\CategoryRules\Service\Matcher;
use Magento\Framework\Indexer\IndexerRegistry;
use Psr\Log\LoggerInterface;

/**
 * Puts the matching products into the category of each rule.
 */
class ApplyService
{
    /** @var \CommerceMigration\CategoryRules\Model\ResourceModel\Rules */
    private Rules $rules;

    /** @var \CommerceMigration\CategoryRules\Model\Conditions */
    private Conditions $conditions;

    /** @var \CommerceMigration\CategoryRules\Service\Matcher */
    private Matcher $matcher;

    /** @var \Magento\Framework\Indexer\IndexerRegistry */
    private IndexerRegistry $indexers;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Rules $rules
     * @param Conditions $conditions
     * @param Matcher $matcher
     * @param IndexerRegistry $indexers
     * @param LoggerInterface $logger
     */
    public function __construct(
        Rules $rules,
        Conditions $conditions,
        Matcher $matcher,
        IndexerRegistry $indexers,
        LoggerInterface $logger
    ) {
        $this->rules = $rules;
        $this->conditions = $conditions;
        $this->matcher = $matcher;
        $this->indexers = $indexers;
        $this->logger = $logger;
    }

    /**
     * Plan the apply service.
     *
     * @param array<string,mixed> $rule
     * @return array{match: int, add: int[], remove: int[], position: int}
     */
    public function plan(array $rule): array
    {
        $matches = $this->matcher->match($this->conditions->read((string) $rule['conditions_serialized']));
        $assigned = $this->rules->assigned((int) $rule['category_id']);

        return [
            'match' => count($matches),
            'add' => array_values(array_diff($matches, array_keys($assigned))),
            'remove' => array_values(array_diff(array_keys($assigned), $matches)),
            'position' => $assigned === [] ? 0 : max($assigned),
        ];
    }

    /**
     * A rule that matches nothing leaves its category as it is.
     *
     * @return int How many categories changed.
     */
    public function run(): int
    {
        $changed = 0;
        foreach ($this->rules->all(true) as $rule) {
            $changed += $this->apply($rule);
        }

        if ($changed) {
            $this->indexers->get('catalog_category_product')->invalidate();
        }

        return $changed;
    }

    /**
     * Apply the apply service.
     *
     * @param array<string,mixed> $rule
     * @return int
     */
    private function apply(array $rule): int
    {
        try {
            $plan = $this->plan($rule);
            if ($plan['match'] === 0) {
                return 0;
            }

            if ($plan['add'] === []) {
                if ($plan['remove'] === []) {
                    return 0;
                }
            }

            $this->rules->change((int) $rule['category_id'], $plan['add'], $plan['remove'], $plan['position']);
        } catch (\Exception $exception) {
            $this->logger->error('Category rule not applied.', [
                'category' => $rule['category_id'],
                'exception' => $exception,
            ]);

            return 0;
        }

        return 1;
    }
}
