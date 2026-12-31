<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Service;

use CommerceMigration\Company\Api\CompanyRepositoryInterface;
use CommerceMigration\Company\Exception\MembershipException;
use CommerceMigration\Company\Model\CompanyFactory;
use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Model\ResourceModel\Member;
use CommerceMigration\Company\Validator\CompanyValidator;
use Magento\Customer\Api\AccountManagementInterface;
use Magento\Customer\Api\Data\CustomerInterfaceFactory;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * A visitor asks for a company account: the company waits for the store's approval.
 */
class RegistrationService
{
    private const PENDING = 0;

    private const FIELDS = [
        'company_name', 'legal_name', 'company_email', 'vat_tax_id', 'reseller_id', 'street', 'city', 'country_id',
        'region', 'region_id', 'postcode', 'telephone',
    ];

    private const REQUIRED = [
        'company_name', 'company_email', 'street', 'city', 'country_id', 'postcode', 'telephone', 'email',
        'firstname', 'lastname',
    ];

    /** @var Config */
    private Config $config;

    /** @var CompanyFactory */
    private CompanyFactory $companyFactory;

    /** @var CompanyRepositoryInterface */
    private CompanyRepositoryInterface $repository;

    /** @var CompanyValidator */
    private CompanyValidator $validator;

    /** @var CustomerInterfaceFactory */
    private CustomerInterfaceFactory $customerFactory;

    /** @var AccountManagementInterface */
    private AccountManagementInterface $accountManagement;

    /** @var AdministratorService */
    private AdministratorService $administrators;

    /** @var Member */
    private Member $members;

    /** @var GroupManagementInterface */
    private GroupManagementInterface $groups;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var Mailer */
    private Mailer $mailer;

    /** @var RegionService */
    private RegionService $regions;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param CompanyFactory $companyFactory
     * @param CompanyRepositoryInterface $repository
     * @param CompanyValidator $validator
     * @param CustomerInterfaceFactory $customerFactory
     * @param AccountManagementInterface $accountManagement
     * @param AdministratorService $administrators
     * @param Member $members
     * @param GroupManagementInterface $groups
     * @param StoreManagerInterface $storeManager
     * @param Mailer $mailer
     * @param RegionService $regions
     */
    public function __construct(
        Config $config,
        CompanyFactory $companyFactory,
        CompanyRepositoryInterface $repository,
        CompanyValidator $validator,
        CustomerInterfaceFactory $customerFactory,
        AccountManagementInterface $accountManagement,
        AdministratorService $administrators,
        Member $members,
        GroupManagementInterface $groups,
        StoreManagerInterface $storeManager,
        Mailer $mailer,
        RegionService $regions
    ) {
        $this->config = $config;
        $this->companyFactory = $companyFactory;
        $this->repository = $repository;
        $this->validator = $validator;
        $this->customerFactory = $customerFactory;
        $this->accountManagement = $accountManagement;
        $this->administrators = $administrators;
        $this->members = $members;
        $this->groups = $groups;
        $this->storeManager = $storeManager;
        $this->mailer = $mailer;
        $this->regions = $regions;
    }

    /**
     * Register the registration service.
     *
     * @param array $post
     * @return int The new company.
     * @throws \Magento\Framework\Exception\LocalizedException
     */
    public function register(array $post): int
    {
        if (!$this->config->isRegistrationAllowed()) {
            throw new MembershipException(__('Company registration is not available.'));
        }

        $values = $this->regions->apply($this->values($post));
        $store = $this->storeManager->getStore();
        $groupId = (int) $this->groups->getDefaultGroup((int) $store->getId())->getId();
        $company = $this->companyFactory->create();
        $company->addData(array_intersect_key($values, array_flip(self::FIELDS)));
        $company->setStatus(self::PENDING);
        $company->setCustomerGroupId($groupId);
        // Checked before the account is made, so a refused company leaves nothing behind.
        $errors = $this->validator->validate($company);
        if ($errors !== []) {
            throw new MembershipException(__(implode(' ', $errors)));
        }

        $customer = $this->customerFactory->create();
        $customer->setEmail($values['email']);
        $customer->setFirstname($values['firstname']);
        $customer->setLastname($values['lastname']);
        $customer->setWebsiteId((int) $store->getWebsiteId());
        $customerId = (int) $this->accountManagement->createAccount($customer)->getId();

        $this->repository->save($company);
        $companyId = (int) $company->getId();
        $this->administrators->assign($companyId, $customerId);
        $this->members->setDetails($customerId, $values['job_title'] ?? '', '');
        $this->members->setCustomerGroup($customerId, $groupId);
        $this->mailer->sendToStore('commerce_company_registration', (int) $store->getId(), [
            'company' => $values['company_name'],
            'name' => $values['firstname'] . ' ' . $values['lastname'],
            'email' => $values['email'],
        ]);

        return $companyId;
    }

    /**
     * Values the registration service.
     *
     * @param array $post
     * @return array<string, string>
     */
    private function values(array $post): array
    {
        $values = [];
        foreach (array_merge(self::FIELDS, ['email', 'firstname', 'lastname', 'job_title']) as $field) {
            $value = is_scalar($post[$field] ?? null) ? trim((string) $post[$field]) : '';
            if ($value === '') {
                if (in_array($field, self::REQUIRED, true)) {
                    throw new MembershipException(__('Fill in all required fields.'));
                }
            }

            if ($value !== '') {
                $values[$field] = $value;
            }
        }

        return $values;
    }
}
