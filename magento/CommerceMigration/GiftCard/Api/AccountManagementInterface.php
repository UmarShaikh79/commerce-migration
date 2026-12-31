<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Api;

/**
 * Gift card accounts for integrations.
 */
interface AccountManagementInterface
{
    /**
     * Get the account management interface.
     *
     * @param string $code
     * @return \CommerceMigration\GiftCard\Api\Data\AccountDetailsInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function get(string $code): \CommerceMigration\GiftCard\Api\Data\AccountDetailsInterface;

    /**
     * Create a card (no code given) or change the one with the code.
     *
     * @param \CommerceMigration\GiftCard\Api\Data\AccountDetailsInterface $account
     * @return \CommerceMigration\GiftCard\Api\Data\AccountDetailsInterface
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function save(
        \CommerceMigration\GiftCard\Api\Data\AccountDetailsInterface $account
    ): \CommerceMigration\GiftCard\Api\Data\AccountDetailsInterface;
}
