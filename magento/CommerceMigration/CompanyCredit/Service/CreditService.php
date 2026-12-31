<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Service;

use CommerceMigration\CompanyCredit\Data\Credit;
use CommerceMigration\CompanyCredit\Data\Operation;
use CommerceMigration\CompanyCredit\Exception\CreditException;
use CommerceMigration\CompanyCredit\Mapper\CreditMapper;
use CommerceMigration\CompanyCredit\Model\ResourceModel\Credit as CreditResource;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\StoreManagerInterface;

/**
 * The only place company credit changes: in a transaction, with the company locked, and always recorded.
 */
class CreditService
{
    // The values Commerce stores in the type column.
    public const ALLOCATE = 1;

    public const UPDATE = 2;

    public const PURCHASE = 3;

    public const REIMBURSE = 4;

    public const REFUND = 5;

    public const REVERT = 6;

    /** @var CreditResource */
    private CreditResource $resource;

    /** @var CreditMapper */
    private CreditMapper $mapper;

    /** @var ResourceConnection */
    private ResourceConnection $resourceConnection;

    /** @var ExchangeRate */
    private ExchangeRate $rates;

    /** @var HistoryWriter */
    private HistoryWriter $history;

    /** @var CreditNotifier */
    private CreditNotifier $notifier;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /**
     * Constructor.
     *
     * @param CreditResource $resource
     * @param CreditMapper $mapper
     * @param ResourceConnection $resourceConnection
     * @param ExchangeRate $rates
     * @param HistoryWriter $history
     * @param CreditNotifier $notifier
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        CreditResource $resource,
        CreditMapper $mapper,
        ResourceConnection $resourceConnection,
        ExchangeRate $rates,
        HistoryWriter $history,
        CreditNotifier $notifier,
        StoreManagerInterface $storeManager
    ) {
        $this->resource = $resource;
        $this->mapper = $mapper;
        $this->resourceConnection = $resourceConnection;
        $this->rates = $rates;
        $this->history = $history;
        $this->notifier = $notifier;
        $this->storeManager = $storeManager;
    }

    /**
     * The credit of a company.
     *
     * @param int $companyId
     * @return Credit
     */
    public function get(int $companyId): Credit
    {
        return $this->mapper->map($this->resource->find($companyId));
    }

    /**
     * Give a company its account when it has none, in the currency of the default website and without a limit.
     *
     * @param int $companyId
     * @return void
     * @throws CreditException
     */
    public function ensureAccount(int $companyId): void
    {
        if ($this->get($companyId)->getId() !== 0) {
            return;
        }

        $this->inTransaction($companyId, function (Credit $credit) use ($companyId): void {
            if ($credit->getId() !== 0) {
                return;
            }

            $this->resource->write(0, [
                'company_id' => $companyId,
                'balance' => '0.0000',
                'currency_code' => (string) $this->storeManager->getWebsite(true)->getBaseCurrencyCode(),
                'exceed_limit' => 0,
            ]);
        });
    }

    /**
     * Change the balance, locked and recorded. A purchase must fit within the limit.
     *
     * The history keeps the amount in the currency of the operation; the balance is in the credit currency.
     *
     * @param int $companyId
     * @param Operation $operation
     * @param bool $limited Must a purchase fit within the limit.
     * @return void
     * @throws CreditException
     */
    public function apply(int $companyId, Operation $operation, bool $limited = true): void
    {
        $this->ensureAccount($companyId);
        $historyId = 0;
        $this->inTransaction($companyId, function (Credit $credit) use ($operation, $limited, &$historyId): void {
            $currency = $credit->getCurrency();
            $from = $operation->getCurrency() !== '' ? $operation->getCurrency() : $currency;
            $amount = round($operation->getAmount() * $this->rates->get($from, $currency), 4);
            if ($limited) {
                $this->assertFits($credit, $operation->getType(), $amount);
            }

            $balance = round($credit->getBalance() + $amount, 4);
            $this->resource->write($credit->getId(), ['balance' => number_format($balance, 4, '.', '')]);
            $historyId = $this->history->write(new Credit(
                $credit->getId(),
                $credit->getLimit(),
                $balance,
                $currency,
                $credit->isExceedAllowed()
            ), $operation);
        });
        if ($operation->getType() !== self::PURCHASE) {
            $this->notifier->notify($historyId);
        }
    }

    /**
     * Run with the company locked.
     *
     * @param int $companyId
     * @param callable $work Receives the account as it is under the lock.
     * @return void
     * @throws CreditException
     */
    public function inTransaction(int $companyId, callable $work): void
    {
        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        try {
            if (!$this->resource->lockCompany($companyId)) {
                throw new CreditException(__('The company does not exist.'));
            }

            $work($this->get($companyId));
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }
    }

    /**
     * A purchase must fit within the limit.
     *
     * @param Credit $credit
     * @param int $type
     * @param float $amount
     * @return void
     * @throws CreditException
     */
    private function assertFits(Credit $credit, int $type, float $amount): void
    {
        if ($type !== self::PURCHASE) {
            return;
        }

        if ($credit->allows(-$amount)) {
            return;
        }

        throw new CreditException(__(
            'Payment On Account cannot be used for this order because your order amount exceeds your '
            . 'credit amount.'
        ));
    }
}
