<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Controller\Account;

use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpGetActionInterface;
use Magento\Framework\Controller\ResultFactory;

/**
 * The Gift Card page of the customer account.
 */
class Index extends Action implements HttpGetActionInterface
{
    /** @var \Magento\Customer\Model\Session */
    private CustomerSession $customerSession;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param CustomerSession $customerSession
     */
    public function __construct(Context $context, CustomerSession $customerSession)
    {
        parent::__construct($context);
        $this->customerSession = $customerSession;
    }

    /**
     * Execute.
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        if (!$this->customerSession->isLoggedIn()) {
            return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('customer/account/login');
        }

        return $this->resultFactory->create(ResultFactory::TYPE_PAGE);
    }
}
