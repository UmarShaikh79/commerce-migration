<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Plugin;

use CommerceMigration\CategoryPermissions\Service\AccessService;
use Magento\Framework\Pricing\Render\PriceBox;

/**
 * Keeps a cached hidden or shown price apart from the other.
 */
class CachePriceByGroup
{
    /** @var AccessService */
    private AccessService $access;

    /**
     * Constructor.
     *
     * @param AccessService $access
     */
    public function __construct(
        AccessService $access
    ) {
        $this->access = $access;
    }

    /**
     * Adds whether the price is allowed to the cache key.
     *
     * @param PriceBox $subject
     * @param string $result
     * @return string
     */
    public function afterGetCacheKey(PriceBox $subject, $result)
    {
        $allowed = $this->access->canSeePrice((int) $subject->getSaleableItem()->getId());

        return $result . ($allowed ? '-allow_price' : '-deny_price');
    }
}
