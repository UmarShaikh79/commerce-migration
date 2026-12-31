<?php
/**
 * @package CommerceMigration_OrderArchive
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\OrderArchive\Controller\Adminhtml\Manage;

use CommerceMigration\OrderArchive\Service\ArchiveService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\ResourceModel\Order\CollectionFactory;
use Magento\Ui\Component\MassAction\Filter;

/**
 * "Move to archive" on the order list.
 */
class MassAdd extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'CommerceMigration_OrderArchive::manage';

    private Filter $filter;

    private CollectionFactory $orders;

    private ArchiveService $service;

    public function __construct(
        Context $context,
        Filter $filter,
        CollectionFactory $orders,
        ArchiveService $service
    ) {
        parent::__construct($context);
        $this->filter = $filter;
        $this->orders = $orders;
        $this->service = $service;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        try {
            $ids = $this->filter->getCollection($this->orders->create())->getAllIds();
            $moved = $this->service->archiveChosen(array_map('intval', $ids));
            $this->messageManager->addSuccessMessage((string) __(
                '%1 orders archived, %2 left because of their status.',
                $moved,
                count($ids) - $moved
            ));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('sales/order/index');
    }
}
