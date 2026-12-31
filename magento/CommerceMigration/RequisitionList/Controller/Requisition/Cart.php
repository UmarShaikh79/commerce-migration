<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Controller\Requisition;

use CommerceMigration\RequisitionList\Controller\AbstractListAction;
use CommerceMigration\RequisitionList\Exception\ListException;
use CommerceMigration\RequisitionList\Model\Config;
use CommerceMigration\RequisitionList\Service\CartService;
use CommerceMigration\RequisitionList\Service\ListService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Psr\Log\LoggerInterface;

/**
 * Puts the ticked items of a list in the cart.
 */
class Cart extends AbstractListAction implements HttpPostActionInterface
{
    /** @var \CommerceMigration\RequisitionList\Service\ListService */
    private ListService $lists;

    /** @var \CommerceMigration\RequisitionList\Service\CartService */
    private CartService $cart;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param Config $config
     * @param LoggerInterface $logger
     * @param ListService $lists
     * @param CartService $cart
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        LoggerInterface $logger,
        ListService $lists,
        CartService $cart
    ) {
        parent::__construct($context, $customerSession, $config, $logger);
        $this->lists = $lists;
        $this->cart = $cart;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $listId = (int) $this->getRequest()->getParam('requisition_id');

        return $this->change(function () use ($listId) {
            $lines = $this->lists->lines($this->customerId(), $listId);
            $selected = array_map('intval', (array) $this->getRequest()->getParam('selected'));
            $lines = array_intersect_key($lines, array_flip($selected));
            if ($lines === []) {
                throw new ListException(__('Tick at least one item.'));
            }

            $result = $this->cart->add($lines);
            foreach ($result['errors'] as $error) {
                $this->messageManager->addErrorMessage($error);
            }

            return $result['added'] > 0 ? (string) __('%1 item(s) added to your cart.', $result['added']) : '';
        }, 'requisition_list/requisition/view', ['requisition_id' => $listId]);
    }
}
