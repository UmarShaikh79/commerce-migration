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
use CommerceMigration\RequisitionList\Model\ResourceModel\Lists;
use Magento\Customer\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * The customer's list names, for pages that are cached for everyone.
 */
class Options extends AbstractListAction implements HttpGetActionInterface
{
    /** @var \CommerceMigration\RequisitionList\Model\ResourceModel\Lists */
    private Lists $resource;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param Session $customerSession
     * @param Config $config
     * @param LoggerInterface $logger
     * @param Lists $resource
     */
    public function __construct(
        Context $context,
        Session $customerSession,
        Config $config,
        LoggerInterface $logger,
        Lists $resource
    ) {
        parent::__construct($context, $customerSession, $config, $logger);
        $this->resource = $resource;
    }

    /**
     * @inheritdoc
     */
    public function dispatch(RequestInterface $request)
    {
        return Action::dispatch($request);
    }

    /**
     * @inheritdoc
     */
    public function execute()
    {
        $lists = [];
        $enabled = $this->config->isListEnabled() && $this->customerSession->isLoggedIn();
        if ($enabled) {
            foreach ($this->resource->ofCustomer($this->customerId()) as $list) {
                $lists[] = ['id' => (int) $list['entity_id'], 'name' => (string) $list['name']];
            }
        }

        $result = $this->resultFactory->create(ResultFactory::TYPE_JSON);

        return $result->setData(['enabled' => $enabled, 'lists' => $lists]);
    }
}
