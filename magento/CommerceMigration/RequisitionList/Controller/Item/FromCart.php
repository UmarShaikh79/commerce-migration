<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Controller\Item;

use CommerceMigration\RequisitionList\Controller\AbstractListAction;
use CommerceMigration\RequisitionList\Exception\ListException;
use CommerceMigration\RequisitionList\Model\Config;
use CommerceMigration\RequisitionList\Service\AddService;
use CommerceMigration\RequisitionList\Service\ListService;
use CommerceMigration\RequisitionList\Service\ProductService;
use Magento\Checkout\Model\Session as CheckoutSession;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Psr\Log\LoggerInterface;

/**
 * Copies what is in the cart to a list.
 */
class FromCart extends AbstractListAction implements HttpPostActionInterface
{
    /** @var \CommerceMigration\RequisitionList\Service\ListService */
    private ListService $lists;

    /** @var \CommerceMigration\RequisitionList\Service\AddService */
    private AddService $adder;

    /** @var \CommerceMigration\RequisitionList\Service\ProductService */
    private ProductService $products;

    /** @var \Magento\Checkout\Model\Session */
    private CheckoutSession $checkoutSession;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param Config $config
     * @param LoggerInterface $logger
     * @param ListService $lists
     * @param AddService $adder
     * @param ProductService $products
     * @param CheckoutSession $checkoutSession
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        LoggerInterface $logger,
        ListService $lists,
        AddService $adder,
        ProductService $products,
        CheckoutSession $checkoutSession
    ) {
        parent::__construct($context, $customerSession, $config, $logger);
        $this->lists = $lists;
        $this->adder = $adder;
        $this->products = $products;
        $this->checkoutSession = $checkoutSession;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        return $this->change(function () {
            $items = $this->checkoutSession->getQuote()->getAllVisibleItems();
            if ($items === []) {
                throw new ListException(__('Your cart is empty.'));
            }

            $listId = $this->chosenList();
            foreach ($items as $item) {
                $request = (array) $item->getBuyRequest()->getData();
                $request['qty'] = (float) $item->getQty();
                $product = $this->products->get((string) $item->getProduct()->getData('sku'));
                $this->adder->add($this->customerId(), $listId, $product, $request);
            }

            return (string) __('Your cart was saved to the requisition list.');
        });
    }

    /**
     * The chosen list, or a new one when a name was typed.
     *
     * @return int
     */
    private function chosenList(): int
    {
        $listId = (int) $this->getRequest()->getParam('requisition_id');
        if ($listId > 0) {
            return $listId;
        }

        return $this->lists->save($this->customerId(), 0, (string) $this->getRequest()->getParam('new_name'), '');
    }
}
