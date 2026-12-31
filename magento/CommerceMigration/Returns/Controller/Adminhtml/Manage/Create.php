<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Controller\Adminhtml\Manage;

use CommerceMigration\Returns\Service\RequestService;
use Magento\Backend\App\Action;
use Magento\Backend\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Controller\ResultInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Opens the return the administrator filled in.
 */
class Create extends Action implements HttpPostActionInterface
{
    public const ADMIN_RESOURCE = 'Magento_Rma::magento_rma';

    /** @var RequestService */
    private RequestService $requests;

    /** @var OrderRepositoryInterface */
    private OrderRepositoryInterface $orders;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param RequestService $requests
     * @param OrderRepositoryInterface $orders
     */
    public function __construct(
        Context $context,
        RequestService $requests,
        OrderRepositoryInterface $orders
    ) {
        parent::__construct($context);
        $this->requests = $requests;
        $this->orders = $orders;
    }

    /**
     * @inheritDoc
     */
    public function execute(): ResultInterface
    {
        /** @var \Magento\Backend\Model\View\Result\Redirect $redirect */
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        $request = $this->getRequest();
        $orderId = (int) $request->getParam('order_id');
        try {
            $rma = $this->requests->create(
                $this->orders->get($orderId),
                (array) $request->getParam('items', []),
                (string) $request->getParam('comment'),
                trim((string) $request->getParam('contact_email')),
                true
            );
        } catch (LocalizedException $exception) {
            $this->messageManager->addErrorMessage($exception->getMessage());

            return $redirect->setPath('returnsadmin/manage/new', ['order_id' => $orderId]);
        }

        $this->messageManager->addSuccessMessage((string) __('You saved the return.'));

        return $redirect->setPath('returnsadmin/manage/edit', ['id' => $rma->id]);
    }
}
