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
use CommerceMigration\RequisitionList\Service\ListService;
use CommerceMigration\RequisitionList\Service\ProductService;
use Magento\Catalog\Controller\Product\View\ViewInterface;
use Magento\Catalog\Helper\Product\View as ViewHelper;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\DataObject;
use Psr\Log\LoggerInterface;

/**
 * The product page of an item, with its choices filled in.
 */
class Configure extends AbstractListAction implements HttpGetActionInterface, ViewInterface
{
    /** @var ListService */
    private ListService $lists;

    /** @var ProductService */
    private ProductService $products;

    /** @var ViewHelper */
    private ViewHelper $viewHelper;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param Config $config
     * @param LoggerInterface $logger
     * @param ListService $lists
     * @param ProductService $products
     * @param ViewHelper $viewHelper
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        LoggerInterface $logger,
        ListService $lists,
        ProductService $products,
        ViewHelper $viewHelper
    ) {
        parent::__construct($context, $customerSession, $config, $logger);
        $this->lists = $lists;
        $this->products = $products;
        $this->viewHelper = $viewHelper;
    }

    /**
     * Handle the request.
     *
     * @return \Magento\Framework\Controller\ResultInterface|\Magento\Framework\App\ResponseInterface
     */
    public function execute()
    {
        $listId = (int) $this->getRequest()->getParam('requisition_id');
        $itemId = (int) $this->getRequest()->getParam('item_id');
        $line = $this->lists->line($this->customerId(), $listId, $itemId);
        $product = $this->products->get($line->getSku());
        $page = $this->resultFactory->create(ResultFactory::TYPE_PAGE);
        // the form of each product type is declared on the product page's handle for that type
        $page->addHandle('catalog_product_view_type_' . $product->getTypeId());
        $params = new DataObject([
            'buy_request' => new DataObject(['qty' => $line->getQty()] + $line->getBuyRequest()),
            'configure_mode' => true,
        ]);
        $this->viewHelper->prepareAndRender($page, (int) $product->getId(), $this, $params);

        return $page;
    }
}
