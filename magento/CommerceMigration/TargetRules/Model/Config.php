<?php
/**
 * @package CommerceMigration_TargetRules
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\TargetRules\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The position settings, under the same paths and with the same values as the module this one replaces.
 */
class Config
{
    public const BOTH = 0;
    public const SELECTED_ONLY = 1;
    public const RULES_ONLY = 2;

    public const SHUFFLE = 0;
    public const BY_PRIORITY = 1;
    public const WEIGHTED_RANDOM = 2;

    /** The most products a list can hold. */
    public const MAX_PRODUCTS = 20;

    private const PATH = 'catalog/magento_targetrule/';
    private const NAMES = [Rule::RELATED => 'related', Rule::UPSELL => 'upsell', Rule::CROSSSELL => 'crosssell'];

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(ScopeConfigInterface $scopeConfig)
    {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Which products a list shows.
     *
     * @param int $type
     * @return int
     */
    public function behaviour(int $type): int
    {
        return $this->value($type, 'position_behavior');
    }

    /**
     * How many products a list shows.
     *
     * @param int $type
     * @return int
     */
    public function limit(int $type): int
    {
        return $this->capped($this->value($type, 'position_limit'));
    }

    /**
     * A limit no higher than a list can hold.
     *
     * @param int $limit
     * @return int
     */
    public function capped(int $limit): int
    {
        return $limit === 0 || $limit > self::MAX_PRODUCTS ? self::MAX_PRODUCTS : $limit;
    }

    /**
     * How the order of a list changes.
     *
     * @param int $type
     * @return int
     */
    public function rotation(int $type): int
    {
        return $this->value($type, 'rotation_mode');
    }

    /**
     * Whether the order changes from view to view.
     *
     * @param int $type
     * @return bool
     */
    public function isShuffled(int $type): bool
    {
        return in_array($this->rotation($type), [self::SHUFFLE, self::WEIGHTED_RANDOM], true);
    }

    /**
     * Asked by the list template.
     *
     * @param int $type
     * @return bool
     */
    public function isWeightedRandom($type): bool
    {
        return $this->rotation((int) $type) === self::WEIGHTED_RANDOM;
    }

    /**
     * One setting of a list.
     *
     * @param int $type
     * @param string $field
     * @return int
     */
    private function value(int $type, string $field): int
    {
        return (int) $this->scopeConfig->getValue(
            self::PATH . self::NAMES[$type] . '_' . $field,
            ScopeInterface::SCOPE_STORE
        );
    }
}
