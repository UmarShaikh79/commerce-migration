<?php
/**
 * @package CommerceMigration_CategoryPermissions
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CategoryPermissions\Service;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Customer\Model\Session;

/**
 * The customer group of the visitor, on pages and in the web API.
 */
class GroupResolver
{
    /** @var \Magento\Authorization\Model\UserContextInterface */
    private UserContextInterface $userContext;

    /** @var \Magento\Customer\Api\CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var \Magento\Customer\Model\Session */
    private Session $session;

    /**
     * Constructor.
     *
     * @param UserContextInterface $userContext
     * @param CustomerRepositoryInterface $customers
     * @param Session $session
     */
    public function __construct(
        UserContextInterface $userContext,
        CustomerRepositoryInterface $customers,
        Session $session
    ) {
        $this->userContext = $userContext;
        $this->customers = $customers;
        $this->session = $session;
    }

    /**
     * The group id, zero for a guest.
     *
     * @return int
     */
    public function get(): int
    {
        $isCustomer = (int) $this->userContext->getUserType() === UserContextInterface::USER_TYPE_CUSTOMER;
        $customerId = (int) $this->userContext->getUserId();
        if ($isCustomer) {
            if ($customerId > 0) {
                return (int) $this->customers->getById($customerId)->getGroupId();
            }
        }

        return (int) $this->session->getCustomerGroupId();
    }

    /**
     * Whether the request is an admin or an integration. Their reads are never filtered.
     *
     * @return bool
     */
    public function isStaff(): bool
    {
        $staff = [UserContextInterface::USER_TYPE_ADMIN, UserContextInterface::USER_TYPE_INTEGRATION];

        return in_array((int) $this->userContext->getUserType(), $staff, true);
    }
}
