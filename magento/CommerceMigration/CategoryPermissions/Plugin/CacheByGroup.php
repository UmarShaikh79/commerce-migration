<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Plugin;

use CommerceMigration\CategoryPermissions\Model\Config;
use CommerceMigration\CategoryPermissions\Service\GroupResolver;
use Magento\Framework\View\Element\AbstractBlock;

/**
 * Keeps a cached menu or price of one group from being shown to another.
 */
class CacheByGroup
{
    /** @var Config */
    private Config $config;

    /** @var GroupResolver */
    private GroupResolver $groups;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param GroupResolver $groups
     */
    public function __construct(
        Config $config,
        GroupResolver $groups
    ) {
        $this->config = $config;
        $this->groups = $groups;
    }

    /**
     * Adds the group to the block's cache key.
     *
     * @param AbstractBlock $subject
     * @param array $result
     * @return array
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetCacheKeyInfo(AbstractBlock $subject, $result)
    {
        if ($this->config->isEnabled()) {
            $result['commerce_customer_group'] = $this->groups->get();
        }

        return $result;
    }
}
