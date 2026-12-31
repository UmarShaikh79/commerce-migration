<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Observer;

use CommerceMigration\GiftCard\Service\CartService;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Message\ManagerInterface;

/**
 * Takes a gift card code typed on the admin order screen.
 */
class ApplyOnAdminOrder implements ObserverInterface
{
    /** @var \CommerceMigration\GiftCard\Service\CartService */
    private CartService $cartService;

    /** @var \Magento\Framework\Message\ManagerInterface */
    private ManagerInterface $messages;

    /**
     * Constructor.
     *
     * @param CartService $cartService
     * @param ManagerInterface $messages
     */
    public function __construct(
        CartService $cartService,
        ManagerInterface $messages
    ) {
        $this->cartService = $cartService;
        $this->messages = $messages;
    }

    /**
     * @inheritdoc
     */
    public function execute(Observer $observer)
    {
        $request = (array) $observer->getEvent()->getData('request');
        $apply = trim((string) ($request['commerce_gift_card'] ?? ''));
        $remove = trim((string) ($request['commerce_gift_card_remove'] ?? ''));
        if ($apply === '') {
            if ($remove === '') {
                return;
            }
        }

        $quote = $observer->getEvent()->getData('order_create_model')->getQuote();
        try {
            if ($remove !== '') {
                $this->cartService->removeByCode($quote, $remove);

                return;
            }

            $this->cartService->apply($quote, $apply);
        } catch (LocalizedException $exception) {
            $this->messages->addErrorMessage($exception->getMessage());
        }
    }
}
