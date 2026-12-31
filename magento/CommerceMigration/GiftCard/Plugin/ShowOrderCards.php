<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Plugin;

use CommerceMigration\GiftCard\Data\OrderGiftCardFactory;
use CommerceMigration\GiftCard\Mapper\CardListMapper;
use Magento\Sales\Api\Data\OrderExtensionFactory;
use Magento\Sales\Api\Data\OrderInterface;
use Magento\Sales\Api\Data\OrderSearchResultInterface;
use Magento\Sales\Api\OrderRepositoryInterface;

/**
 * Shows the gift card amounts of an order in the API.
 */
class ShowOrderCards
{
    /** @var OrderExtensionFactory */
    private OrderExtensionFactory $factory;

    /** @var CardListMapper */
    private CardListMapper $listMapper;

    /** @var OrderGiftCardFactory */
    private OrderGiftCardFactory $cards;

    /**
     * Constructor.
     *
     * @param OrderExtensionFactory $factory
     * @param CardListMapper $listMapper
     * @param OrderGiftCardFactory $cards
     */
    public function __construct(
        OrderExtensionFactory $factory,
        CardListMapper $listMapper,
        OrderGiftCardFactory $cards
    ) {
        $this->factory = $factory;
        $this->listMapper = $listMapper;
        $this->cards = $cards;
    }

    /**
     * Runs after get().
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderInterface $result
     * @return OrderInterface
     */
    public function afterGet(OrderRepositoryInterface $subject, OrderInterface $result)
    {
        $this->attach($result);

        return $result;
    }

    /**
     * Runs after getList().
     *
     * @param OrderRepositoryInterface $subject
     * @param OrderSearchResultInterface $result
     * @return OrderSearchResultInterface
     */
    public function afterGetList(OrderRepositoryInterface $subject, OrderSearchResultInterface $result)
    {
        foreach ($result->getItems() as $item) {
            $this->attach($item);
        }

        return $result;
    }

    /**
     * Attach the show order cards.
     *
     * @param OrderInterface $order
     * @return void
     */
    private function attach(OrderInterface $order): void
    {
        $extension = $order->getExtensionAttributes() ?: $this->factory->create();
        $cards = [];
        foreach ($this->listMapper->read($order->getData('gift_cards')) as $applied) {
            $card = $this->cards->create();
            $card->setData('id', $applied->getAccountId());
            $card->setData('code', $applied->getCode());
            $card->setData('amount', $applied->getAmount());
            $card->setData('base_amount', $applied->getBaseAmount());
            $cards[] = $card;
        }
        $extension->setGiftCards($cards);
        $extension->setBaseGiftCardsAmount((float) $order->getData('base_gift_cards_amount'));
        $extension->setGiftCardsAmount((float) $order->getData('gift_cards_amount'));
        $extension->setBaseGiftCardsInvoiced((float) $order->getData('base_gift_cards_invoiced'));
        $extension->setGiftCardsInvoiced((float) $order->getData('gift_cards_invoiced'));
        $extension->setBaseGiftCardsRefunded((float) $order->getData('base_gift_cards_refunded'));
        $extension->setGiftCardsRefunded((float) $order->getData('gift_cards_refunded'));
        $order->setExtensionAttributes($extension);
    }
}
