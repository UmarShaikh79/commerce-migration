<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Validator;

use CommerceMigration\GiftCard\Api\Data\AccountInterface;

/**
 * Says why a card cannot be used to pay. Checkout relies on it from phase 2.
 */
class RedemptionValidator
{
    /**
     * Validate.
     *
     * @param AccountInterface $account
     * @param int $websiteId
     * @param string $today Y-m-d in the store's time zone.
     * @return string Empty when the card can be used.
     */
    public function validate(AccountInterface $account, int $websiteId, string $today): string
    {
        if ($account->getStatus() !== AccountInterface::STATUS_ENABLED) {
            return (string) __('This gift card is not active.');
        }

        if ($account->getWebsiteId() !== $websiteId) {
            return (string) __('This gift card cannot be used on this website.');
        }

        $expires = $account->getDateExpires();
        if ($expires !== null) {
            if ($expires < $today) {
                return (string) __('This gift card has expired.');
            }
        }

        if ($account->getState() !== AccountInterface::STATE_AVAILABLE) {
            return (string) __('This gift card has no balance left.');
        }

        if ($account->getBalance() <= 0) {
            return (string) __('This gift card has no balance left.');
        }

        return '';
    }
}
