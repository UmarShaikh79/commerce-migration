<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Service;

use Magento\Customer\Model\CustomerRegistry;

/**
 * Which points emails a customer wants.
 *
 * The original store's attributes are hidden system attributes, which the customer repository neither
 * returns nor saves, so they are read and written on the customer model.
 */
class SubscriptionService
{
    /** @var \Magento\Customer\Model\CustomerRegistry */
    private CustomerRegistry $customers;

    /**
     * Constructor.
     *
     * @param CustomerRegistry $customers
     */
    public function __construct(CustomerRegistry $customers)
    {
        $this->customers = $customers;
    }

    /**
     * Whether an email is wanted.
     *
     * @param int $customerId
     * @param string $code
     * @return bool
     */
    public function wants(int $customerId, string $code): bool
    {
        return (bool) $this->customers->retrieve($customerId)->getData($code);
    }

    /**
     * Save both choices.
     *
     * @param int $customerId
     * @param bool $updates
     * @param bool $warnings
     * @return void
     */
    public function save(int $customerId, bool $updates, bool $warnings): void
    {
        $customer = $this->customers->retrieve($customerId);
        $choices = [
            NotificationService::UPDATE_ATTRIBUTE => (int) $updates,
            NotificationService::WARNING_ATTRIBUTE => (int) $warnings,
        ];
        foreach ($choices as $code => $value) {
            $customer->setData($code, $value);
            $customer->getResource()->saveAttribute($customer, $code);
        }
    }
}
