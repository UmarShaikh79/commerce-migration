<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Exception\BalanceException;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Module\Manager;
use Magento\Store\Model\ScopeInterface;

/**
 * Turns the balance of a redeemable card into store credit of its owner.
 */
class RedeemService
{
    private const STORE_CREDIT_MODULE = 'CommerceMigration_StoreCredit';
    private const STORE_CREDIT_ENABLED = 'customer/magento_customerbalance/is_enabled';

    /** @var AccountReader */
    private AccountReader $reader;

    /** @var BalanceService */
    private BalanceService $balanceService;

    /** @var StoreCreditGateway */
    private StoreCreditGateway $storeCredit;

    /** @var ResourceConnection */
    private ResourceConnection $resourceConnection;

    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /** @var Manager */
    private Manager $modules;

    /**
     * Constructor.
     *
     * @param AccountReader $reader
     * @param BalanceService $balanceService
     * @param StoreCreditGateway $storeCredit
     * @param ResourceConnection $resourceConnection
     * @param ScopeConfigInterface $scopeConfig
     * @param Manager $modules
     */
    public function __construct(
        AccountReader $reader,
        BalanceService $balanceService,
        StoreCreditGateway $storeCredit,
        ResourceConnection $resourceConnection,
        ScopeConfigInterface $scopeConfig,
        Manager $modules
    ) {
        $this->reader = $reader;
        $this->balanceService = $balanceService;
        $this->storeCredit = $storeCredit;
        $this->resourceConnection = $resourceConnection;
        $this->scopeConfig = $scopeConfig;
        $this->modules = $modules;
    }

    /**
     * Tells whether it is available.
     *
     * @return bool Whether this store can turn a card into store credit.
     */
    public function isAvailable(): bool
    {
        return $this->modules->isEnabled(self::STORE_CREDIT_MODULE)
            && $this->scopeConfig->isSetFlag(self::STORE_CREDIT_ENABLED, ScopeInterface::SCOPE_WEBSITE);
    }

    /**
     * Redeem the redeem service.
     *
     * @param string $code
     * @param int $customerId
     * @param int $websiteId
     * @return float The amount that became store credit.
     * @throws BalanceException
     */
    public function redeem(string $code, int $customerId, int $websiteId): float
    {
        if (!$this->isAvailable()) {
            throw new BalanceException(__('You cannot redeem a gift card now.'));
        }

        $account = $this->reader->findByCode($code);
        if ($account === null) {
            throw new BalanceException(__('This gift card code is not valid.'));
        }

        $problem = $this->reader->problem($account, $websiteId);
        if ($problem !== '') {
            throw new BalanceException(__($problem));
        }

        if (!$account->getData('is_redeemable')) {
            throw new BalanceException(__('This gift card cannot be redeemed.'));
        }

        return $this->move((int) $account->getId(), $account->getCode(), $customerId, $websiteId);
    }

    /**
     * The card is emptied and the store credit added together, or not at all.
     *
     * @param int $accountId
     * @param string $code
     * @param int $customerId
     * @param int $websiteId
     * @return float
     * @throws \Exception
     */
    private function move(int $accountId, string $code, int $customerId, int $websiteId): float
    {
        $info = (string) __('Gift Card Redeemed: %1. For customer #%2.', $code, $customerId);
        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        try {
            $amount = $this->balanceService->redeem($accountId, $info);
            $reason = StoreCreditGateway::REDEEMED;
            if (!$this->storeCredit->credit($customerId, $websiteId, $amount, $reason, $info)) {
                throw new BalanceException(__('You cannot redeem a gift card now.'));
            }

            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return $amount;
    }
}
