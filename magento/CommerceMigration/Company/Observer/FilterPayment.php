<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Observer;

use CommerceMigration\Company\Model\Config;
use CommerceMigration\Company\Service\MethodFilter;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;

/**
 * Hides payment methods a company may not use.
 */
class FilterPayment implements ObserverInterface
{
    /** @var \CommerceMigration\Company\Service\MethodFilter */
    private MethodFilter $filter;

    /** @var Config */
    private Config $config;

    /**
     * Constructor.
     *
     * @param MethodFilter $filter
     * @param Config $config
     */
    public function __construct(
        MethodFilter $filter,
        Config $config
    ) {
        $this->filter = $filter;
        $this->config = $config;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $event = $observer->getEvent();
        $result = $event->getData('result');
        $quote = $event->getData('quote');
        if (!$this->config->isActive()) {
            return;
        }

        if (!$quote) {
            return;
        }

        if (!$result->getData('is_available')) {
            return;
        }

        $code = (string) $event->getData('method_instance')->getCode();
        if ($code === 'free') {
            return;
        }

        if ($this->filter->isAllowed('payment', (int) $quote->getCustomerId(), $code)) {
            return;
        }

        $result->setData('is_available', false);
    }
}
