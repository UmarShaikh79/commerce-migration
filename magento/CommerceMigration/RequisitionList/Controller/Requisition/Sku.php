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
use CommerceMigration\RequisitionList\Service\SkuService;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Psr\Log\LoggerInterface;

/**
 * Adds a product by SKU.
 */
class Sku extends AbstractListAction implements HttpPostActionInterface
{
    /** @var \CommerceMigration\RequisitionList\Service\SkuService */
    private SkuService $skus;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param Config $config
     * @param LoggerInterface $logger
     * @param SkuService $skus
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        LoggerInterface $logger,
        SkuService $skus
    ) {
        parent::__construct($context, $customerSession, $config, $logger);
        $this->skus = $skus;
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $request = $this->getRequest();
        $listId = (int) $request->getParam('requisition_id');

        return $this->change(function () use ($request, $listId) {
            $sku = (string) $request->getParam('sku');
            $this->skus->add($this->customerId(), $listId, $sku, (float) $request->getParam('sku_qty'));

            return (string) __('%1 was added.', $sku);
        }, 'requisition_list/requisition/view', ['requisition_id' => $listId]);
    }
}
