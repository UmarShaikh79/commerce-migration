<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Controller\Adminhtml\Manage;

use CommerceMigration\PurchaseOrder\Exception\PurchaseOrderException;
use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;
use Psr\Log\LoggerInterface;

/**
 * Turns a company's purchase orders on or off.
 */
class Save extends Action implements HttpPostActionInterface
{
    /** @var \CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders */
    private Orders $orders;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Orders $orders
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        Orders $orders,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->orders = $orders;
        $this->logger = $logger;
    }

    public const ADMIN_RESOURCE = 'CommerceMigration_PurchaseOrder::manage';

    /**
     * @inheritdoc
     */
    public function execute()
    {
        try {
            $companyId = (int) $this->getRequest()->getParam('company_id');
            if (!$this->orders->enableCompany($companyId, (bool) $this->getRequest()->getParam('enabled'))) {
                throw new PurchaseOrderException(__('There is no company %1.', $companyId));
            }
            $this->messageManager->addSuccessMessage((string) __('The company was saved.'));
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Not saved.', ['exception' => $exception]);
            $this->messageManager->addErrorMessage((string) __('It could not be saved.'));
        }

        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);

        return $redirect->setPath('purchaseorderadmin/manage/index');
    }
}
