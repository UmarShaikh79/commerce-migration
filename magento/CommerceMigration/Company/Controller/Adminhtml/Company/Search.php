<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Controller\Adminhtml\Company;

use CommerceMigration\Company\Model\ResourceModel\Company as CompanyResource;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * Companies for the searchable list on the customer page.
 */
class Search extends Action implements HttpGetActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_Company::companies';

    private const PAGE_SIZE = 50;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Company */
    private CompanyResource $resource;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param CompanyResource $resource
     */
    public function __construct(
        Context $context,
        CompanyResource $resource
    ) {
        parent::__construct($context);
        $this->resource = $resource;
    }

    /**
     * Execute.
     *
     * @return \Magento\Framework\Controller\Result\Json
     */
    public function execute()
    {
        $found = $this->resource->searchByName(
            (string) $this->getRequest()->getParam('searchKey'),
            (int) $this->getRequest()->getParam('page'),
            self::PAGE_SIZE
        );
        $options = [];
        foreach ($found['rows'] as $id => $name) {
            $options[$id] = ['value' => (string) $id, 'label' => $name, 'is_active' => 1, 'path' => 'ID ' . $id];
        }

        $result = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        return $result->setData(['options' => $options, 'total' => $found['total']]);
    }
}
