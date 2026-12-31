<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Controller\Item;

use CommerceMigration\RequisitionList\Controller\AbstractListAction;
use CommerceMigration\RequisitionList\Model\Config;
use CommerceMigration\RequisitionList\Service\AddService;
use CommerceMigration\RequisitionList\Service\ListService;
use CommerceMigration\RequisitionList\Service\ProductService;
use Magento\Catalog\Api\ProductRepositoryInterface;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Psr\Log\LoggerInterface;

/**
 * Adds the product chosen on the product page to a list.
 */
class Add extends AbstractListAction implements HttpPostActionInterface
{
    /** @var \CommerceMigration\RequisitionList\Service\ListService */
    private ListService $lists;

    /** @var \CommerceMigration\RequisitionList\Service\AddService */
    private AddService $adder;

    /** @var \CommerceMigration\RequisitionList\Service\ProductService */
    private ProductService $products;

    /** @var \Magento\Catalog\Api\ProductRepositoryInterface */
    private ProductRepositoryInterface $repository;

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
     * @param ProductRepositoryInterface $repository
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        LoggerInterface $logger,
        ListService $lists,
        AddService $adder,
        ProductService $products,
        ProductRepositoryInterface $repository
    ) {
        parent::__construct($context, $customerSession, $config, $logger);
        $this->lists = $lists;
        $this->adder = $adder;
        $this->products = $products;
        $this->repository = $repository;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        return $this->change(function () {
            $productId = (int) $this->getRequest()->getParam('product');
            $sku = (string) $this->repository->getById($productId)->getData('sku');
            $product = $this->products->get($sku);
            $request = $this->getRequest()->getParams();
            $this->products->prepare($product, $request);
            $this->adder->add($this->customerId(), $this->chosenList(), $product, $request);

            return (string) __('%1 was added to the requisition list.', $product->getName());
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
