<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Block\Adminhtml\Creditmemo;

use CommerceMigration\StoreCredit\Model\Config;
use Magento\Backend\Block\Template;
use Magento\Backend\Block\Template\Context;
use Magento\Framework\Registry;

/**
 * The "Refund to Store Credit" choice on a new credit memo.
 */
class Refund extends Template
{
    /** @var Registry */
    private Registry $registry;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Registry $registry
     * @param Config $config
     * @param array $data
     */
    public function __construct(Context $context, Registry $registry, Config $config, array $data = [])
    {
        parent::__construct($context, $data);
        $this->registry = $registry;
        $this->config = $config;
    }

    /**
     * A guest has no store credit.
     *
     * @return bool
     */
    public function canRefundToCredit(): bool
    {
        return (bool) $this->registry->registry('current_creditmemo')->getOrder()->getCustomerId();
    }

    /**
     * The most that can go to store credit: the used store credit and the money refund, in base currency.
     *
     * @return float
     */
    public function getMaximum(): float
    {
        $creditmemo = $this->registry->registry('current_creditmemo');

        return round(
            (float) $creditmemo->getBaseGrandTotal() + (float) $creditmemo->getData('base_customer_balance_amount'),
            2
        );
    }

    /**
     * Tells whether it is ticked.
     *
     * @return bool
     */
    public function isTicked(): bool
    {
        return $this->config->isRefundToCreditAutomatic();
    }
}
