<?php
/**
 * @package CommerceMigration_RequisitionList
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RequisitionList\Controller\Item;

use CommerceMigration\RequisitionList\Controller\AbstractListAction;
use CommerceMigration\RequisitionList\Data\Line;
use CommerceMigration\RequisitionList\Mapper\OptionsMapper;
use CommerceMigration\RequisitionList\Model\Config;
use CommerceMigration\RequisitionList\Service\AddService;
use CommerceMigration\RequisitionList\Service\ListService;
use CommerceMigration\RequisitionList\Service\ProductService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * Saves the choices made again for an item.
 */
class Update extends AbstractListAction implements HttpPostActionInterface
{
    /** @var ListService */
    private ListService $lists;

    /** @var AddService */
    private AddService $adder;

    /** @var ProductService */
    private ProductService $products;

    /** @var OptionsMapper */
    private OptionsMapper $mapper;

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
     * @param OptionsMapper $mapper
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        LoggerInterface $logger,
        ListService $lists,
        AddService $adder,
        ProductService $products,
        OptionsMapper $mapper
    ) {
        parent::__construct($context, $customerSession, $config, $logger);
        $this->lists = $lists;
        $this->adder = $adder;
        $this->products = $products;
        $this->mapper = $mapper;
    }

    /**
     * Handle the request.
     *
     * @return \Magento\Framework\Controller\ResultInterface|\Magento\Framework\App\ResponseInterface
     */
    public function execute()
    {
        $listId = (int) $this->getRequest()->getParam('list_id');
        $itemId = (int) $this->getRequest()->getParam('item_id');
        $path = 'requisition_list/requisition/view';

        return $this->change(function () use ($listId, $itemId) {
            $line = $this->lists->line($this->customerId(), $listId, $itemId);
            $product = $this->products->get($line->getSku());
            $request = $this->getRequest()->getParams();
            $candidates = $this->products->prepare($product, $request);
            $choices = $this->mapper->choices($this->adder->completed($candidates[0], $request));
            $qty = (float) ($request['qty'] ?? $line->getQty());
            $new = new Line($line->getSku(), $qty, $choices);
            $this->lists->replaceItem($this->customerId(), $listId, $itemId, (int) $product->getId(), $new);

            return (string) __('%1 was updated.', $product->getName());
        }, $path, ['requisition_id' => $listId]);
    }
}
