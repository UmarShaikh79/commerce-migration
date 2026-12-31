<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Api\Data\AccountInterface;
use CommerceMigration\GiftCard\Data\AccountInput;
use CommerceMigration\GiftCard\Model\Account;
use CommerceMigration\GiftCard\Model\AccountFactory;
use CommerceMigration\GiftCard\Model\ResourceModel\Account as AccountResource;
use CommerceMigration\GiftCard\Validator\AccountValidator;
use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Exception\LocalizedException;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * Saves a gift card entered in the admin.
 */
class AccountSaveService
{
    /** @var \CommerceMigration\GiftCard\Model\AccountFactory */
    private AccountFactory $factory;

    /** @var \CommerceMigration\GiftCard\Model\ResourceModel\Account */
    private AccountResource $resource;

    /** @var \CommerceMigration\GiftCard\Validator\AccountValidator */
    private AccountValidator $validator;

    /** @var \CommerceMigration\GiftCard\Service\CodePoolService */
    private CodePoolService $codePool;

    /** @var \CommerceMigration\GiftCard\Service\BalanceService */
    private BalanceService $balanceService;

    /** @var \Magento\Framework\App\ResourceConnection */
    private ResourceConnection $resourceConnection;

    /** @var \Magento\Framework\Stdlib\DateTime\DateTime */
    private DateTime $dateTime;

    /**
     * Constructor.
     *
     * @param AccountFactory $factory
     * @param AccountResource $resource
     * @param AccountValidator $validator
     * @param CodePoolService $codePool
     * @param BalanceService $balanceService
     * @param ResourceConnection $resourceConnection
     * @param DateTime $dateTime
     */
    public function __construct(
        AccountFactory $factory,
        AccountResource $resource,
        AccountValidator $validator,
        CodePoolService $codePool,
        BalanceService $balanceService,
        ResourceConnection $resourceConnection,
        DateTime $dateTime
    ) {
        $this->factory = $factory;
        $this->resource = $resource;
        $this->validator = $validator;
        $this->codePool = $codePool;
        $this->balanceService = $balanceService;
        $this->resourceConnection = $resourceConnection;
        $this->dateTime = $dateTime;
    }

    /**
     * Save.
     *
     * @param AccountInput $input
     * @param string $info Who did it, for the history.
     * @return int Account id.
     * @throws LocalizedException
     */
    public function save(AccountInput $input, string $info): int
    {
        $errors = $this->validator->validate($input);
        if ($errors !== []) {
            throw new LocalizedException(__(implode(' ', $errors)));
        }

        $connection = $this->resourceConnection->getConnection();
        $connection->beginTransaction();
        try {
            $accountId = $input->getAccountId() === 0 ? $this->create($input, $info) : $this->update($input, $info);
            $connection->commit();
        } catch (\Exception $exception) {
            $connection->rollBack();
            throw $exception;
        }

        return $accountId;
    }

    /**
     * Makes a deleted card again under its old code, empty, so that money can go back to it.
     *
     * @param string $code
     * @param int $websiteId
     * @param string $info
     * @return int Account id.
     * @throws LocalizedException
     */
    public function restore(string $code, int $websiteId, string $info): int
    {
        $account = $this->factory->create();
        $account->setData('code', $code);
        $account->setData('status', AccountInterface::STATUS_ENABLED);
        $account->setData('state', AccountInterface::STATE_USED);
        $account->setData('is_redeemable', 0);
        $account->setData('website_id', $websiteId);
        $account->setData('balance', 0);
        $account->setData('date_created', $this->dateTime->gmtDate('Y-m-d'));
        $this->resource->save($account);
        $this->balanceService->recordCreated((int) $account->getId(), 0.0, $info);

        return (int) $account->getId();
    }

    /**
     * A new card gets a code from the pool.
     *
     * @param AccountInput $input
     * @param string $info
     * @return int
     * @throws LocalizedException
     */
    private function create(AccountInput $input, string $info): int
    {
        $account = $this->factory->create();
        $this->assign($account, $input);
        $account->setData('code', $this->codePool->take());
        $account->setData('date_created', $this->dateTime->gmtDate('Y-m-d'));
        $account->setData('balance', $input->getBalance());
        $this->resource->save($account);
        $this->balanceService->recordCreated((int) $account->getId(), (float) $input->getBalance(), $info);

        return (int) $account->getId();
    }

    /**
     * The code and the history stay; a new balance goes through the balance service.
     *
     * @param AccountInput $input
     * @param string $info
     * @return int
     * @throws LocalizedException
     */
    private function update(AccountInput $input, string $info): int
    {
        $account = $this->factory->create();
        $this->resource->load($account, $input->getAccountId());
        if (!$account->getId()) {
            throw new LocalizedException(__('The gift card does not exist.'));
        }

        $this->assign($account, $input);
        $account->unsetData('balance');
        $account->unsetData('state');
        $this->resource->save($account);
        $this->balanceService->set((int) $account->getId(), (float) $input->getBalance(), $info);

        return (int) $account->getId();
    }

    /**
     * What both a new and a stored card take from the form.
     *
     * @param Account $account
     * @param AccountInput $input
     * @return void
     */
    private function assign(Account $account, AccountInput $input): void
    {
        $account->setData('status', $input->getStatus());
        $account->setData('is_redeemable', (int) $input->isRedeemable());
        $account->setData('website_id', $input->getWebsiteId());
        $account->setData('date_expires', $input->getDateExpires());
    }
}
