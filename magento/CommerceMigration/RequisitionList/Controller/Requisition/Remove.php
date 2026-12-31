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
use CommerceMigration\RequisitionList\Service\ListService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Psr\Log\LoggerInterface;

/**
 * Removes one item.
 */
class Remove extends AbstractListAction implements HttpPostActionInterface
{
    /** @var \CommerceMigration\RequisitionList\Service\ListService */
    private ListService $lists;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param Config $config
     * @param LoggerInterface $logger
     * @param ListService $lists
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        LoggerInterface $logger,
        ListService $lists
    ) {
        parent::__construct($context, $customerSession, $config, $logger);
        $this->lists = $lists;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $listId = (int) $this->getRequest()->getParam('requisition_id');

        return $this->change(function () use ($listId) {
            $this->lists->removeItem($this->customerId(), $listId, (int) $this->getRequest()->getParam('item_id'));

            return (string) __('The item was removed.');
        }, 'requisition_list/requisition/view', ['requisition_id' => $listId]);
    }
}
