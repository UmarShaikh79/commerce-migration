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
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * A list as a CSV file of SKU and quantity, as Commerce exports it.
 */
class Export extends AbstractListAction implements HttpGetActionInterface
{
    /** @var ListService */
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
     * Handle the request.
     *
     * @return \Magento\Framework\Controller\ResultInterface|\Magento\Framework\App\ResponseInterface
     */
    public function execute()
    {
        $listId = (int) $this->getRequest()->getParam('requisition_id');
        $list = $this->lists->get($this->customerId(), $listId);
        $rows = ['sku,qty'];
        foreach ($this->lists->lines($this->customerId(), $listId) as $line) {
            $sku = (string) $line->getSku();
            // A spreadsheet would run a value starting like this as a formula.
            if ($sku !== '') {
                if (str_contains("=+-@\t\r", $sku[0])) {
                    $sku = "'" . $sku;
                }
            }

            $rows[] = '"' . str_replace('"', '""', $sku) . '",' . $line->getQty();
        }

        $name = (string) preg_replace('/[^A-Za-z0-9._-]+/', '_', (string) $list['name']);

        return $this->resultFactory->create(ResultFactory::TYPE_RAW)
            ->setHeader('Content-Type', 'text/csv', true)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '.csv"', true)
            ->setContents(implode("\n", $rows) . "\n");
    }
}
