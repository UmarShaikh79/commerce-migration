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
 * Copies or moves items to another list.
 */
class Transfer extends AbstractListAction implements HttpPostActionInterface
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
            $count = $this->transfers->transfer(
                $this->customerId(),
                $listId,
                (int) $request->getParam('target_id'),
                array_map('intval', (array) $request->getParam('selected')),
                (bool) $request->getParam('move')
            );

            return (string) __('%1 item(s) transferred.', $count);
        }, 'requisition_list/requisition/view', ['requisition_id' => $listId]);
    }
}
