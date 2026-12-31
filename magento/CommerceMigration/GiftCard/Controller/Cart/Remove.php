<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Controller\Cart;

use CommerceMigration\GiftCard\Service\CartService;
use Magento\Checkout\Model\Session;
use Psr\Log\LoggerInterface;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Takes a gift card off the cart. The form key is checked by Magento, as for every POST.
 */
class Remove extends Action implements HttpPostActionInterface
{
    /** @var \CommerceMigration\GiftCard\Service\CartService */
    private CartService $cartService;

    /** @var \Magento\Checkout\Model\Session */
    private Session $checkoutSession;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param CartService $cartService
     * @param Session $checkoutSession
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        CartService $cartService,
        Session $checkoutSession,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->cartService = $cartService;
        $this->checkoutSession = $checkoutSession;
        $this->logger = $logger;
    }

    /**
     * Execute.
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        try {
            $accountId = (int) $this->getRequest()->getParam('account_id');
            $this->cartService->remove($this->checkoutSession->getQuote(), $accountId);
        } catch (\Exception $exception) {
            $this->logger->error('Gift card not removed: ' . $exception->getMessage(), ['exception' => $exception]);

            return $this->answer(false, (string) __('The gift card could not be removed.'));
        }

        return $this->answer(true, (string) __('The gift card was removed.'));
    }

    /**
     * Checkout asks by script and wants the answer; the cart page is a normal form.
     *
     * @param bool $success
     * @param string $message
     * @return \Magento\Framework\Controller\ResultInterface
     */
    private function answer(bool $success, string $message)
    {
        if ($this->getRequest()->isAjax()) {
            return $this->resultFactory->create(ResultFactory::TYPE_JSON)
                ->setData(['success' => $success, 'message' => $message]);
        }

        $this->report($success, $message);

        return $this->resultFactory->create(ResultFactory::TYPE_REDIRECT)->setPath('checkout/cart');
    }

    /**
     * Leaves the answer for the next page.
     *
     * @param bool $success
     * @param string $message
     * @return void
     */
    private function report(bool $success, string $message): void
    {
        if ($success) {
            $this->messageManager->addSuccessMessage($message);

            return;
        }

        $this->messageManager->addErrorMessage($message);
    }
}
