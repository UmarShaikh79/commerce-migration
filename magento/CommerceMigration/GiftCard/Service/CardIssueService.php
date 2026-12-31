<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Model\Product\Type\GiftCard;
use CommerceMigration\GiftCard\Model\ResourceModel\SoldCards;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Sales\Model\Order;
use Magento\Sales\Model\Order\Item;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;
use Psr\Log\LoggerInterface;

/**
 * Makes the cards an order has earned and sends them. Running it again makes nothing twice.
 */
class CardIssueService
{
    public const ON_ORDER = 1;
    public const ON_INVOICE = 9;
    private const PATH = 'giftcard/general/order_item_status';

    /** @var SoldCards */
    private SoldCards $soldCards;

    /** @var CardFactoryService */
    private CardFactoryService $cards;

    /** @var CardMailer */
    private CardMailer $mailer;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /** @var ResourceConnection */
    private ResourceConnection $resource;

    /** @var LoggerInterface */
    private LoggerInterface $logger;

    /**
     * Constructor.
     *
     * @param SoldCards $soldCards
     * @param CardFactoryService $cards
     * @param CardMailer $mailer
     * @param ScopeConfigInterface $scopeConfig
     * @param StoreManagerInterface $stores
     * @param ResourceConnection $resource
     * @param LoggerInterface $logger
     */
    public function __construct(
        SoldCards $soldCards,
        CardFactoryService $cards,
        CardMailer $mailer,
        ScopeConfigInterface $scopeConfig,
        StoreManagerInterface $stores,
        ResourceConnection $resource,
        LoggerInterface $logger
    ) {
        $this->soldCards = $soldCards;
        $this->cards = $cards;
        $this->mailer = $mailer;
        $this->scopeConfig = $scopeConfig;
        $this->stores = $stores;
        $this->resource = $resource;
        $this->logger = $logger;
    }

    /**
     * Issue the card issue service.
     *
     * @param Order $order
     * @return void
     */
    public function issue(Order $order): void
    {
        $when = (int) $this->scopeConfig->getValue(self::PATH, ScopeInterface::SCOPE_STORE, $order->getStoreId());
        foreach ($order->getAllItems() as $item) {
            if ($item->getProductType() !== GiftCard::CODE) {
                continue;
            }

            $earned = $when === self::ON_ORDER ? $item->getQtyOrdered() : $item->getQtyInvoiced();
            $this->issueItem($order, $item, (int) $earned);
        }
    }

    /**
     * A failure is logged and noted on the order; the order itself is never undone by it.
     *
     * @param Order $order
     * @param Item $item
     * @param int $earned
     * @return void
     */
    private function issueItem(Order $order, Item $item, int $earned): void
    {
        $connection = $this->resource->getConnection();
        $connection->beginTransaction();
        try {
            $options = $this->soldCards->lock((int) $item->getId());
            $codes = (array) ($options[GiftCard::CREATED] ?? []);
            $new = [];
            $websiteId = (int) $this->stores->getStore($order->getStoreId())->getWebsiteId();
            for ($i = count($codes); $i < $earned; $i++) {
                $new[] = $this->cards->create(
                    (float) ($options[GiftCard::AMOUNT] ?? $item->getBasePrice()),
                    $websiteId,
                    (bool) ($options['giftcard_is_redeemable'] ?? true),
                    (int) ($options['giftcard_lifetime'] ?? 0),
                    (string) __('Bought in order #%1.', $order->getIncrementId())
                );
            }

            if ($new !== []) {
                $options[GiftCard::CREATED] = array_merge($codes, $new);
                $this->soldCards->save((int) $item->getId(), $options);
            }

            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            $message = 'Gift cards not made for order ' . $order->getIncrementId();
            $this->logger->critical($message . ': ' . $exception->getMessage(), ['exception' => $exception]);

            return;
        }

        $item->setProductOptions($options);
        $options[GiftCard::AMOUNT] = $options[GiftCard::AMOUNT] ?? $item->getBasePrice();
        $this->send($order, $options, $new);
    }

    /**
     * A printed card has no recipient email, so nothing is sent for it.
     *
     * @param Order $order
     * @param array<string,mixed> $options
     * @param string[] $codes
     * @return void
     */
    private function send(Order $order, array $options, array $codes): void
    {
        $email = (string) ($options['giftcard_recipient_email'] ?? '');
        if ($email === '') {
            return;
        }

        if ($codes === []) {
            return;
        }

        $this->mailer->sendBought($email, $codes, [
            'amount' => $options[GiftCard::AMOUNT] ?? 0,
            'name' => $options['giftcard_recipient_name'] ?? '',
            'sender' => $options['giftcard_sender_name'] ?? '',
            'sender_email' => $options['giftcard_sender_email'] ?? '',
            'message' => $options['giftcard_message'] ?? '',
            'redeemable' => $options['giftcard_is_redeemable'] ?? false,
            'template' => $options['giftcard_email_template'] ?? '',
        ], (int) $order->getStoreId());
    }
}
