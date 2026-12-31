<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Plugin;

use CommerceMigration\Company\Model\ResourceModel\Company as CompanyResource;
use CommerceMigration\Company\Model\ResourceModel\Member as MemberResource;
use Magento\Customer\Model\Customer\DataProviderWithDefaultAddresses;
use Magento\Framework\AuthorizationInterface;

/**
 * Puts the customer's company on the admin customer form.
 */
class CustomerFormData
{
    /** @var \CommerceMigration\Company\Model\ResourceModel\Member */
    private MemberResource $memberResource;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Company */
    private CompanyResource $companyResource;

    /** @var \Magento\Framework\AuthorizationInterface */
    private AuthorizationInterface $authorization;

    /**
     * Constructor.
     *
     * @param MemberResource $memberResource
     * @param CompanyResource $companyResource
     * @param AuthorizationInterface $authorization
     */
    public function __construct(
        MemberResource $memberResource,
        CompanyResource $companyResource,
        AuthorizationInterface $authorization
    ) {
        $this->memberResource = $memberResource;
        $this->companyResource = $companyResource;
        $this->authorization = $authorization;
    }

    /**
     * After get data.
     *
     * @param DataProviderWithDefaultAddresses $subject
     * @param array|null $result
     * @return array|null
     * @SuppressWarnings(PHPMD.UnusedFormalParameter)
     */
    public function afterGetData(DataProviderWithDefaultAddresses $subject, $result)
    {
        if (!$this->authorization->isAllowed('CommerceMigration_Company::companies')) {
            return $result;
        }

        foreach ((array) $result as $customerId => $data) {
            $member = $this->memberResource->find((int) $customerId);
            if ($member === null) {
                continue;
            }

            $companyId = (int) $member['company_id'];
            $result[$customerId]['commerce_company'] = [
                'company_id' => (string) $companyId,
                'options' => [['value' => (string) $companyId, 'label' => $this->companyResource->getName($companyId)]],
            ];
        }

        return $result;
    }
}
