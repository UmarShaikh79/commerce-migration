<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Controller\Adminhtml\Company;

use CommerceMigration\Company\Model\ResourceModel\Company\CollectionFactory;
use CommerceMigration\Company\Service\StatusService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Ui\Component\MassAction\Filter;

/**
 * Gives the selected companies one status.
 */
class MassStatus extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_Company::save';

    /** @var \Magento\Ui\Component\MassAction\Filter */
    private Filter $filter;

    /** @var \CommerceMigration\Company\Model\ResourceModel\Company\CollectionFactory */
    private CollectionFactory $collectionFactory;

    /** @var \CommerceMigration\Company\Service\StatusService */
    private StatusService $statusService;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Filter $filter
     * @param CollectionFactory $collectionFactory
     * @param StatusService $statusService
     */
    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $collectionFactory,
        StatusService $statusService
    ) {
        parent::__construct($context);
        $this->filter = $filter;
        $this->collectionFactory = $collectionFactory;
        $this->statusService = $statusService;
    }

    /**
     * Execute.
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('*/*/');
        try {
            $collection = $this->filter->getCollection($this->collectionFactory->create());
            $changed = $this->statusService->changeMany(
                array_map('intval', $collection->getAllIds()),
                (int) $this->getRequest()->getParam('status')
            );
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());

            return $redirect;
        }

        $this->messageManager->addSuccessMessage(__('%1 companies were updated.', $changed));

        return $redirect;
    }
}
