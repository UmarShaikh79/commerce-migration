<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Model\StatusPool;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\CustomerInterface;
use Magento\Framework\Exception\LocalizedException;

/**
 * Refuses the sign in of users their company has switched off.
 */
class GuardLogin
{
    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private Member $members;

    /** @var \CommerceMigration\Company\Api\CompanyRepositoryInterface */
    private CompanyRepositoryInterface $companies;

    /** @var \CommerceMigration\Company\Model\StatusPool */
    private StatusPool $statuses;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Member $members
     * @param CompanyRepositoryInterface $companies
     * @param StatusPool $statuses
     * @param Config $config
     */
    public function __construct(
        Member $members,
        CompanyRepositoryInterface $companies,
        StatusPool $statuses,
        Config $config
    ) {
        $this->members = $members;
        $this->companies = $companies;
        $this->statuses = $statuses;
        $this->config = $config;
    }

    /**
     * Runs after authenticate().
     *
     * @param AccountManagementInterface $subject
     * @param CustomerInterface $customer
     * @return CustomerInterface
     * @throws LocalizedException
     */
    public function afterAuthenticate(AccountManagementInterface $subject, CustomerInterface $customer)
    {
        if (!$this->config->isActive()) {
            return $customer;
        }

        $member = $this->members->find((int) $customer->getId());
        if ($member === null) {
            return $customer;
        }

        if ((int) $member['company_id'] === 0) {
            return $customer;
        }

        if ((int) $member['status'] !== 1) {
            throw new LocalizedException(__('This account is locked.'));
        }

        $status = (int) $this->companies->get((int) $member['company_id'])->getStatus();
        if ($this->statuses->canLogin($status, (int) $customer->getWebsiteId() ?: null)) {
            return $customer;
        }

        if ($status === 0) {
            throw new LocalizedException(
                __('Your account is not yet approved. If you have questions, please contact the seller.')
            );
        }

        throw new LocalizedException(__('This account is locked.'));
    }
}
