<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Controller\Account;

use CommerceMigration\GiftCard\Service\AttemptLimiter;
use CommerceMigration\GiftCard\Service\BalanceCheckService;
use CommerceMigration\GiftCard\Service\Visitor;
use Magento\Customer\Model\Session as CustomerSession;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Checks the balance of a code for a signed-in customer.
 */
class Check extends Action implements HttpPostActionInterface
{
    /** @var \Magento\Customer\Model\Session */
    private CustomerSession $customerSession;

    /** @var \CommerceMigration\GiftCard\Service\BalanceCheckService */
    private BalanceCheckService $balanceCheck;

    /** @var \CommerceMigration\GiftCard\Service\AttemptLimiter */
    private AttemptLimiter $limiter;

    /** @var \CommerceMigration\GiftCard\Service\Visitor */
    private Visitor $visitor;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param CustomerSession $customerSession
     * @param BalanceCheckService $balanceCheck
     * @param AttemptLimiter $limiter
     * @param Visitor $visitor
     */
    public function __construct(
        Context $context,
        CustomerSession $customerSession,
        BalanceCheckService $balanceCheck,
        AttemptLimiter $limiter,
        Visitor $visitor
    ) {
        parent::__construct($context);
        $this->customerSession = $customerSession;
        $this->balanceCheck = $balanceCheck;
        $this->limiter = $limiter;
        $this->visitor = $visitor;
    }

    /**
     * Execute.
     *
     * @return \Magento\Framework\Controller\Result\Redirect
     */
    public function execute()
    {
        $redirect = $this->resultFactory->create(ResultFactory::TYPE_REDIRECT);
        if (!$this->customerSession->isLoggedIn()) {
            return $redirect->setPath('customer/account/login');
        }

        $redirect->setPath('giftcard/account');
        $visitor = $this->visitor->identify();
        if ($this->limiter->isBlocked($visitor)) {
            $this->messageManager->addErrorMessage(__('Too many wrong codes. Try again later.'));

            return $redirect;
        }

        try {
            $code = trim((string) $this->getRequest()->getParam('giftcard_code'));
            $this->messageManager->addSuccessMessage($this->balanceCheck->describe($code));
        } catch (LocalizedException $exception) {
            $this->limiter->fail($visitor);
            $this->messageManager->addErrorMessage($exception->getMessage());
        }

        return $redirect;
    }
}
