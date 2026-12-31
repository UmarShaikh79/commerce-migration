<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Controller\Cart;

use CommerceMigration\StoreCredit\Exception\BalanceException;
use CommerceMigration\StoreCredit\Service\CartService;
use Magento\Checkout\Model\Session;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Psr\Log\LoggerInterface;

/**
 * The customer's choice to use store credit, from the cart or the checkout.
 */
class Apply extends Action implements HttpPostActionInterface
{
    /** @var \CommerceMigration\StoreCredit\Service\CartService */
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
     * @inheritdoc
     */
    public function execute()
    {
        $use = (bool) $this->getRequest()->getParam('use');
        try {
            $this->cartService->toggle($this->checkoutSession->getQuote(), $use);
        } catch (BalanceException $exception) {
            return $this->answer(false, $exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Store credit not applied: ' . $exception->getMessage(), ['exception' => $exception]);

            return $this->answer(false, (string) __('Store credit could not be applied.'));
        }

        $message = $use ? __('Store credit is used.') : __('Store credit is not used.');

        return $this->answer(true, (string) $message);
    }

    /**
     * JSON for the checkout, a redirect for the cart.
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
