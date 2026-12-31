<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Ui\DataProvider;

use CommerceMigration\Company\Model\ResourceModel\Company\CollectionFactory;
use CommerceMigration\Company\Model\ResourceModel\CustomerAccount;
use CommerceMigration\Company\Service\MethodSettings;
use Magento\Customer\Api\GroupManagementInterface;
use Magento\Framework\App\Request\DataPersistorInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Ui\DataProvider\AbstractDataProvider;

/**
 * The stored company, or what was entered before a failed save.
 */
class CompanyFormDataProvider extends AbstractDataProvider
{
    public const PERSISTED = 'commerce_company';

    /** @var \Magento\Framework\App\Request\DataPersistorInterface */
    private DataPersistorInterface $dataPersistor;

    /** @var \CommerceMigration\Company\Model\ResourceModel\CustomerAccount */
    private CustomerAccount $customerAccount;

    /** @var \Magento\Framework\App\RequestInterface */
    private RequestInterface $request;

    /** @var \Magento\Customer\Api\GroupManagementInterface */
    private GroupManagementInterface $groupManagement;

    /** @var MethodSettings */
    private MethodSettings $methodSettings;

    /**
     * Constructor.
     *
     * @param string $name
     * @param string $primaryFieldName
     * @param string $requestFieldName
     * @param CollectionFactory $collectionFactory
     * @param DataPersistorInterface $dataPersistor
     * @param CustomerAccount $customerAccount
     * @param RequestInterface $request
     * @param GroupManagementInterface $groupManagement
     * @param MethodSettings $methodSettings
     * @param array $meta
     * @param array $data
     */
    public function __construct(
        $name,
        $primaryFieldName,
        $requestFieldName,
        CollectionFactory $collectionFactory,
        DataPersistorInterface $dataPersistor,
        CustomerAccount $customerAccount,
        RequestInterface $request,
        GroupManagementInterface $groupManagement,
        MethodSettings $methodSettings,
        array $meta = [],
        array $data = []
    ) {
        parent::__construct($name, $primaryFieldName, $requestFieldName, $meta, $data);
        $this->collection = $collectionFactory->create();
        $this->dataPersistor = $dataPersistor;
        $this->customerAccount = $customerAccount;
        $this->request = $request;
        $this->groupManagement = $groupManagement;
        $this->methodSettings = $methodSettings;
    }

    /**
     * Get data.
     *
     * @return array<int|string, array<string, mixed>>
     */
    public function getData()
    {
        $data = $this->request->getParam($this->getRequestFieldName()) ? $this->stored() : $this->blank();

        $entered = $this->dataPersistor->get(self::PERSISTED);
        if ($entered) {
            $data[$entered['entity_id'] ?? ''] = $entered;
            $this->dataPersistor->clear(self::PERSISTED);
        }

        return $data;
    }

    /**
     * The company being edited. The form has already filtered the collection to its id.
     *
     * @return array<int|string, array<string, mixed>>
     */
    private function stored(): array
    {
        $data = [];
        foreach ($this->collection->getItems() as $company) {
            $data[$company->getId()] = $company->getData() + $this->administrator((int) $company->getAdministratorId())
                + $this->methodSettings->values((int) $company->getId());
        }

        return $data;
    }

    /**
     * A new company starts in the store's default customer group. The collection is not loaded.
     *
     * @return array<string, array<string, mixed>>
     */
    private function blank(): array
    {
        return ['' => ['customer_group_id' => (string) $this->groupManagement->getDefaultGroup()->getId()]];
    }

    /**
     * The administrator's email and website, when there is one.
     *
     * @param int $customerId
     * @return array<string, mixed>
     */
    private function administrator(int $customerId): array
    {
        if ($customerId === 0) {
            return [];
        }

        $customer = $this->customerAccount->get($customerId);
        if ($customer === null) {
            return [];
        }

        return ['administrator_email' => $customer['email'], 'website_id' => (string) $customer['website_id']];
    }
}
