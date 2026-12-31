<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Controller\Requisition;

use CommerceMigration\RequisitionList\Controller\AbstractListAction;
use CommerceMigration\RequisitionList\Model\Config;
use CommerceMigration\RequisitionList\Service\TransferService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Psr\Log\LoggerInterface;

/**
 * Adds an order to a list.
 */
class Order extends AbstractListAction implements HttpPostActionInterface
{
    /** @var \CommerceMigration\RequisitionList\Service\TransferService */
    private TransferService $transfers;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param Config $config
     * @param LoggerInterface $logger
     * @param TransferService $transfers
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        LoggerInterface $logger,
        TransferService $transfers
    ) {
        parent::__construct($context, $customerSession, $config, $logger);
        $this->transfers = $transfers;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $request = $this->getRequest();
        $listId = (int) $request->getParam('requisition_id');

        return $this->change(function () use ($request, $listId) {
            $orderId = (int) $request->getParam('order_id');
            $count = $this->transfers->addOrder($this->customerId(), $orderId, $listId);

            return (string) __('%1 item(s) added to the list.', $count);
        });
    }
}
