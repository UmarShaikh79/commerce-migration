<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Plugin;

use Magento\Sales\Block\Adminhtml\Order\Create\Data;

/**
 * Puts the store credit box inside the order form, which shows once a customer and store are chosen.
 */
class ShowOrderCreateBox
{
    private const ORDER_TOTAL = '<section class="admin__page-section order-summary">';

    /**
     * The box goes above the order total, or at the end when the screen has no such section.
     *
     * @param Data $subject
     * @param string $result
     * @return string
     */
    public function afterToHtml(Data $subject, $result)
    {
        $box = $subject->getChildHtml('commerce_store_credit');
        $position = strpos($result, self::ORDER_TOTAL);
        if ($position === false) {
            return $result . $box;
        }

        return substr_replace($result, $box, $position, 0);
    }
}
