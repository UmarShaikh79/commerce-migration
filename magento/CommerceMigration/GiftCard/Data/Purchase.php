<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Data;

use Magento\Framework\DataObject;

/**
 * What a buyer filled in for one gift card.
 */
class Purchase extends DataObject
{
    public const KEYS = [
        'giftcard_amount',
        'custom_giftcard_amount',
        'giftcard_sender_name',
        'giftcard_sender_email',
        'giftcard_recipient_name',
        'giftcard_recipient_email',
        'giftcard_message',
    ];

    /**
     * Text the purchase.
     *
     * @param string $key
     * @return string
     */
    public function text(string $key): string
    {
        return trim((string) $this->getData($key));
    }
}
