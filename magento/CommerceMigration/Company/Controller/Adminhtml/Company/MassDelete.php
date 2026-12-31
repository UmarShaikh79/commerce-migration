<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Controller\Adminhtml\Company;

use CommerceMigration\Company\Model\ResourceModel\Account;
use CommerceMigration\Company\Model\ResourceModel\Company\CollectionFactory;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;

/**
 * Deletes the chosen companies.
 */
class MassDelete extends Action implements HttpPostActionInterface
{
    /** @var \Magento\Ui\Component\MassAction\Filter */
    private Filter $filter;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Company\CollectionFactory */
    private CollectionFactory $collectionFactory;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Account */
    private Account $accounts;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param Account $accounts
     */
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory,
        Account $accounts
    ) {
        parent::__construct($context);
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        $this->accounts = $accounts;
    }

    public const ADMIN_RESOURCE = 'CommerceMigration_Company::save';

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/');
        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
            $ids = array_map('intval', $collection->getAllIds());
            $count = $ids === [] ? 0 : $this->accounts->deleteCompanies($ids);
            $this->messageManager->addSuccessMessage(__('%1 companies were deleted.', $count));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        return $redirect;
    }
}
