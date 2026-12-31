<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Block\Adminhtml;

use CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;

/**
 * The newest purchase orders for the admin.
 */
class Latest extends Template
{
    /** @var \CommerceMigration\PurchaseOrder\Model\ResourceModel\Orders */
    private Orders $orders;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Orders $orders
     */
    public function __construct(
        Context $context,
        Orders $orders
    ) {
        parent::__construct($context);
        $this->orders = $orders;
    }

    /** @var string */
    protected $_template = 'CommerceMigration_PurchaseOrder::latest.phtml';

    /**
     * Get orders.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getOrders(): array
    {
        return $this->orders->latest();
    }
}
