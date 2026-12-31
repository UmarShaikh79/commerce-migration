<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings, under the same paths Commerce uses, so that a migrated store keeps its choices.
 */
class Config
{
    /** @var \Magento\Framework\App\Config\ScopeConfigInterface */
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
     * Whether points work on this website.
     *
     * @param int|null $websiteId
     * @return bool
     */
    public function isEnabled(?int $websiteId = null): bool
    {
        return $this->number('general/is_enabled', $websiteId) === 1
            && $this->number('general/is_enabled_on_front', $websiteId) === 1;
    }

    /**
     * Whether customers see the history.
     *
     * @return bool
     */
    public function showHistory(): bool
    {
        return $this->number('general/publish_history') === 1;
    }

    /**
     * A numeric setting under magento_reward/.
     *
     * @param string $path
     * @param int|null $websiteId
     * @return int
     */
    public function number(string $path, ?int $websiteId = null): int
    {
        $value = $this->scopeConfig->getValue('magento_reward/' . $path, ScopeInterface::SCOPE_WEBSITE, $websiteId);

        return max(0, (int) $value);
    }

    /**
     * Text the config.
     *
     * @param string $path Below magento_reward.
     * @param int $websiteId
     * @return string
     */
    public function text(string $path, int $websiteId): string
    {
        $value = $this->scopeConfig->getValue('magento_reward/' . $path, ScopeInterface::SCOPE_WEBSITE, $websiteId);

        return (string) $value;
    }

    /**
     * The history column that says when points run out.
     *
     * @param int $websiteId
     * @return string
     */
    public function expiryField(int $websiteId): string
    {
        return $this->text('general/expiry_calculation', $websiteId) === 'dynamic'
            ? 'expired_at_dynamic'
            : 'expired_at_static';
    }
}
