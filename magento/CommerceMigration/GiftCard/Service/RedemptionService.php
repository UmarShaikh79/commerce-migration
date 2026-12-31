<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Api\Data\AccountInterface;
use CommerceMigration\GiftCard\Data\ReturnedShare;
use CommerceMigration\GiftCard\Exception\BalanceException;
use CommerceMigration\GiftCard\Mapper\CardListMapper;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Sales\Model\Order;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Takes money from the cards of an order, and gives it back.
 */
class RedemptionService
{
    /** @var \CommerceMigration\GiftCard\Mapper\CardListMapper */
    private CardListMapper $listMapper;

    /** @var \CommerceMigration\GiftCard\Service\AccountReader */
    private AccountReader $reader;

    /** @var \CommerceMigration\GiftCard\Service\BalanceService */
    private BalanceService $balanceService;

    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resourceConnection;

    /** @var \CommerceMigration\GiftCard\Service\AccountSaveService */
    private AccountSaveService $saver;

    /** @var \Magento\Store\Model\StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param CardListMapper $listMapper
     * @param AccountReader $reader
     * @param BalanceService $balanceService
     * @param ResourceConnection $resourceConnection
     * @param StoreManagerInterface $storeManager
     * @param AccountSaveService $saver
     */
    public function __construct(
        CardListMapper $listMapper,
        AccountReader $reader,
        BalanceService $balanceService,
        ResourceConnection $resourceConnection,
        StoreManagerInterface $storeManager,
        AccountSaveService $saver
    ) {
        $this->listMapper = $listMapper;
        $this->reader = $reader;
        $this->balanceService = $balanceService;
        $this->resourceConnection = $resourceConnection;
        $this->storeManager = $storeManager;
        $this->saver = $saver;
    }

    /**
     * All cards of the order, or none.
     *
     * @param Order $order
     * @return void
     * @throws BalanceException When a card can no longer pay what the order expects of it.
     */
    public function take(Order $order): void
    {
        $cards = $this->listMapper->read($order->getData('gift_cards'));
        if ($cards === []) {
            return;
        }

        $websiteId = (int) $this->storeManager->getStore($order->getStoreId())->getWebsiteId();
        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        try {
            foreach ($cards as $card) {
                $account = $this->reader->get($card->getAccountId());
                $problem = $account === null
                    ? (string) __('The gift card does not exist.')
                    : $this->reader->problem($account, $websiteId);
                if ($problem !== '') {
                    throw new BalanceException(__($problem));
                }

                $info = (string) __('Order #%1.', $order->getIncrementId());
                $this->balanceService->change(
                    $card->getAccountId(),
                    -$card->getBaseAmount(),
                    BalanceService::USED,
                    $info
                );
                $card->setData('authorized', $card->getBaseAmount());
            }

            $connection->commit();
            $order->setData('gift_cards', $this->listMapper->write($cards));
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    /**
     * Puts money back on the cards an order used, the first card first. A deleted card is made again under its code.
     *
     * @param Order $order
     * @param float $baseAmount
     * @param string $info
     * @param bool $onlyUsable Refuse a card that is switched off or expired.
     * @return ReturnedShare[] What each card got back.
     * @throws LocalizedException
     */
    public function giveBack(Order $order, float $baseAmount, string $info, bool $onlyUsable = false): array
    {
        $shares = $this->release($order, $baseAmount);
        $websiteId = (int) $this->storeManager->getStore($order->getStoreId())->getWebsiteId();
        foreach ($shares as $share) {
            $accountId = $this->accountId($share, $websiteId, $info);
            if ($onlyUsable) {
                $this->assertUsable($accountId);
            }

            $this->balanceService->change($accountId, $share->getAmount(), BalanceService::UPDATED, $info);
        }

        return $shares;
    }

    /**
     * Marks money of the order as returned, without saying where it goes.
     *
     * @param Order $order
     * @param float $baseAmount
     * @return ReturnedShare[]
     */
    public function release(Order $order, float $baseAmount): array
    {
        $cards = $this->listMapper->read($order->getData('gift_cards'));
        $left = round($baseAmount, 4);
        $shares = [];
        foreach ($cards as $card) {
            $amount = round(min($left, $card->getBaseAmount() - $card->getReturned()), 4);
            if ($amount <= 0) {
                continue;
            }

            $card->setData('returned', round($card->getReturned() + $amount, 4));
            $left = round($left - $amount, 4);
            $shares[] = new ReturnedShare($card->getAccountId(), $card->getCode(), $amount);
        }
        $order->setData('gift_cards', $this->listMapper->write($cards));

        return $shares;
    }

    /**
     * The card with this code now, made again when it was deleted.
     *
     * @param ReturnedShare $share
     * @param int $websiteId
     * @param string $info
     * @return int
     * @throws LocalizedException
     */
    private function accountId(ReturnedShare $share, int $websiteId, string $info): int
    {
        $account = $this->reader->findByCode($share->getCode());
        if ($account !== null) {
            return (int) $account->getId();
        }

        return $this->saver->restore($share->getCode(), $websiteId, $info);
    }

    /**
     * A refund does not put money on a card nobody can use.
     *
     * @param int $accountId
     * @return void
     * @throws BalanceException
     */
    private function assertUsable(int $accountId): void
    {
        $account = $this->reader->get($accountId);
        if ($account === null) {
            throw new BalanceException(__('The gift card does not exist.'));
        }

        if ($account->getStatus() !== AccountInterface::STATUS_ENABLED) {
            throw new BalanceException(__('Gift card %1 is not active.', $account->getCode()));
        }

        if ($this->reader->isExpired($account)) {
            throw new BalanceException(__('Gift card %1 has expired.', $account->getCode()));
        }
    }
}
