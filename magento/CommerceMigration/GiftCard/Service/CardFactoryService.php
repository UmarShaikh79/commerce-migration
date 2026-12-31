<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Api\Data\AccountInterface;
use CommerceMigration\GiftCard\Data\AccountInputFactory;
use CommerceMigration\GiftCard\Exception\CodePoolException;
use CommerceMigration\GiftCard\Model\ResourceModel\CodePool;
use Magento\Framework\Stdlib\DateTime\DateTime;

/**
 * Makes the account of one sold gift card.
 */
class CardFactoryService
{
    /** @var AccountSaveService */
    private AccountSaveService $saver;

    /** @var AccountInputFactory */
    private AccountInputFactory $inputs;

    /** @var AccountReader */
    private AccountReader $reader;

    /** @var CodePool */
    private CodePool $pool;

    /** @var CodePoolService */
    private CodePoolService $poolService;

    /** @var DateTime */
    private DateTime $dateTime;

    /**
     * Constructor.
     *
     * @param AccountSaveService $saver
     * @param AccountInputFactory $inputs
     * @param AccountReader $reader
     * @param CodePool $pool
     * @param CodePoolService $poolService
     * @param DateTime $dateTime
     */
    public function __construct(
        AccountSaveService $saver,
        AccountInputFactory $inputs,
        AccountReader $reader,
        CodePool $pool,
        CodePoolService $poolService,
        DateTime $dateTime
    ) {
        $this->saver = $saver;
        $this->inputs = $inputs;
        $this->reader = $reader;
        $this->pool = $pool;
        $this->poolService = $poolService;
        $this->dateTime = $dateTime;
    }

    /**
     * Create the card factory service.
     *
     * @param float $amount base currency
     * @param int $websiteId
     * @param bool $redeemable
     * @param int $lifetime days, zero for no expiry
     * @param string $info history note
     * @return string the new code
     * @throws CodePoolException
     */
    public function create(float $amount, int $websiteId, bool $redeemable, int $lifetime, string $info): string
    {
        if ($this->pool->countFree() === 0) {
            $this->poolService->fill();
        }

        $expires = $lifetime > 0
            ? $this->dateTime->gmtDate('Y-m-d', $this->dateTime->gmtTimestamp() + $lifetime * 86400)
            : null;
        $input = $this->inputs->create();
        $input->setData('account_id', 0);
        $input->setData('status', AccountInterface::STATUS_ENABLED);
        $input->setData('is_redeemable', $redeemable);
        $input->setData('website_id', $websiteId);
        $input->setData('balance', $amount);
        $input->setData('date_expires', $expires);
        $accountId = $this->saver->save($input, $info);

        return $this->reader->get($accountId)->getCode();
    }
}
