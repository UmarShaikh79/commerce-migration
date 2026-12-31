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
 * Shows no price where the visitor may not see it.
 */
class HidePrice
{
    /** @var \CommerceMigration\CategoryPermissions\Service\AccessService */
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
     * Empty the price box.
     *
     * @param PriceBox $subject
     * @param string $result
     * @return string
     */
    public function afterToHtml(PriceBox $subject, $result)
    {
        return $this->access->canSeePrice((int) $subject->getSaleableItem()->getId()) ? $result : '';
    }
}
