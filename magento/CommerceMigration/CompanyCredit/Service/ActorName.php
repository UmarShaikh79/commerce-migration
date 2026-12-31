<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Customer\Api\CustomerNameGenerationInterface;
use Magento\Customer\Api\CustomerRepositoryInterface;
use Magento\Framework\Exception\NoSuchEntityException;
use Magento\Integration\Api\IntegrationServiceInterface;
use Magento\User\Model\UserFactory;

/**
 * Name of the person or integration behind a history entry.
 */
class ActorName
{
    /** @var UserContextInterface */
    private UserContextInterface $userContext;

    /** @var UserFactory */
    private UserFactory $userFactory;

    /** @var CustomerRepositoryInterface */
    private CustomerRepositoryInterface $customers;

    /** @var CustomerNameGenerationInterface */
    private CustomerNameGenerationInterface $customerNames;

    /** @var IntegrationServiceInterface */
    private IntegrationServiceInterface $integrations;

    /**
     * Constructor.
     *
     * @param UserContextInterface $userContext
     * @param UserFactory $userFactory
     * @param CustomerRepositoryInterface $customers
     * @param CustomerNameGenerationInterface $customerNames
     * @param IntegrationServiceInterface $integrations
     */
    public function __construct(
        UserContextInterface $userContext,
        UserFactory $userFactory,
        CustomerRepositoryInterface $customers,
        CustomerNameGenerationInterface $customerNames,
        IntegrationServiceInterface $integrations
    ) {
        $this->userContext = $userContext;
        $this->userFactory = $userFactory;
        $this->customers = $customers;
        $this->customerNames = $customerNames;
        $this->integrations = $integrations;
    }

    /**
     * Name of whoever is acting now.
     *
     * @return string
     */
    public function current(): string
    {
        return $this->of((int) $this->userContext->getUserType(), (int) $this->userContext->getUserId());
    }

    /**
     * Name by user type and id, empty when unknown.
     *
     * @param int $type
     * @param int $id
     * @return string
     */
    public function of(int $type, int $id): string
    {
        if ($id === 0) {
            return '';
        }

        if ($type === UserContextInterface::USER_TYPE_ADMIN) {
            $user = $this->userFactory->create()->load($id);

            return trim($user->getFirstName() . ' ' . $user->getLastName());
        }

        if ($type === UserContextInterface::USER_TYPE_INTEGRATION) {
            return (string) $this->integrations->get($id)->getName();
        }

        if ($type !== UserContextInterface::USER_TYPE_CUSTOMER) {
            return '';
        }

        try {
            return $this->customerNames->getCustomerName($this->customers->getById($id));
        } catch (NoSuchEntityException $exception) {
            return '';
        }
    }
}
