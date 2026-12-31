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
use CommerceMigration\GiftCard\Service\AttemptLimiter;
use CommerceMigration\GiftCard\Service\Visitor;
use Psr\Log\LoggerInterface;
use Magento\Framework\App\Action\Action;
use Magento\Framework\App\Action\Context;
use Magento\Framework\App\Action\HttpPostActionInterface;
use Magento\Framework\Controller\ResultFactory;
use Magento\Framework\Exception\LocalizedException;

/**
 * Applies a gift card to the cart. The form key is checked by Magento, as for every POST.
 */
class Add extends Action implements HttpPostActionInterface
{
    /** @var \CommerceMigration\GiftCard\Service\CartService */
    private CartService $cartService;

    /** @var \Magento\Checkout\Model\Session */
    private Session $checkoutSession;

    /** @var \CommerceMigration\GiftCard\Service\AttemptLimiter */
    private AttemptLimiter $limiter;

    /** @var \CommerceMigration\GiftCard\Service\Visitor */
    private Visitor $visitor;

    /** @var \Psr\Log\LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param Context $context
     * @param CartService $cartService
     * @param Session $checkoutSession
     * @param AttemptLimiter $limiter
     * @param Visitor $visitor
     * @param LoggerInterface $logger
     */
    public function __construct(
        Context $context,
        CartService $cartService,
        Session $checkoutSession,
        AttemptLimiter $limiter,
        Visitor $visitor,
        LoggerInterface $logger
    ) {
        parent::__construct($context);
        $this->cartService = $cartService;
        $this->checkoutSession = $checkoutSession;
        $this->limiter = $limiter;
        $this->visitor = $visitor;
        $this->logger = $logger;
    }

    /**
     * Execute.
     *
     * @return \Magento\Framework\Controller\ResultInterface
     */
    public function execute()
    {
        $visitor = $this->visitor->identify();
        if ($this->limiter->isBlocked($visitor)) {
            return $this->answer(false, (string) __('Too many wrong codes. Try again later.'));
        }

        $code = trim((string) $this->getRequest()->getParam('giftcard_code'));
        if ($code === '') {
            return $this->answer(false, (string) __('Enter a gift card code.'));
        }

        if (strlen($code) > 255) {
            return $this->answer(false, (string) __('Enter a gift card code.'));
        }

        try {
            $this->cartService->apply($this->checkoutSession->getQuote(), $code);
        } catch (LocalizedException $exception) {
            $this->limiter->fail($visitor);

            return $this->answer(false, $exception->getMessage());
        } catch (\Exception $exception) {
            $this->logger->error('Gift card not applied: ' . $exception->getMessage(), ['exception' => $exception]);

            return $this->answer(false, (string) __('The gift card could not be applied.'));
        }

        return $this->answer(true, (string) __('The gift card was added.'));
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
