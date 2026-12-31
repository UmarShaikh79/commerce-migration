<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use CommerceMigration\GiftCard\Model\Account;
use CommerceMigration\GiftCard\Model\AccountFactory;
use CommerceMigration\GiftCard\Model\ResourceModel\Account as AccountResource;
use CommerceMigration\GiftCard\Validator\RedemptionValidator;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;

/**
 * Finds a card and says whether it can be used.
 */
class AccountReader
{
    /** @var \CommerceMigration\GiftCard\Model\AccountFactory */
    private AccountFactory $factory;

    /** @var \CommerceMigration\GiftCard\Model\ResourceModel\Account */
    private AccountResource $resource;

    /** @var \CommerceMigration\GiftCard\Validator\RedemptionValidator */
    private RedemptionValidator $validator;

    /** @var \Magento\Framework\Stdlib\DateTime\TimezoneInterface */
    private TimezoneInterface $timezone;

    /**
     * Constructor.
     *
     * @param AccountFactory $factory
     * @param AccountResource $resource
     * @param RedemptionValidator $validator
     * @param TimezoneInterface $timezone
     */
    public function __construct(
        AccountFactory $factory,
        AccountResource $resource,
        RedemptionValidator $validator,
        TimezoneInterface $timezone
    ) {
        $this->factory = $factory;
        $this->resource = $resource;
        $this->validator = $validator;
        $this->timezone = $timezone;
    }

    /**
     * Get.
     *
     * @param int $accountId
     * @return Account|null
     */
    public function get(int $accountId): ?Account
    {
        if ($accountId <= 0) {
            return null;
        }

        $account = $this->factory->create();
        $this->resource->load($account, $accountId);

        return $account->getId() ? $account : null;
    }

    /**
     * Find by code.
     *
     * @param string $code
     * @return Account|null
     */
    public function findByCode(string $code): ?Account
    {
        return $this->get($this->resource->findIdByCode($code));
    }

    /**
     * Why the card cannot pay on a website today.
     *
     * @param Account $account
     * @param int $websiteId
     * @return string Empty when it can.
     */
    public function problem(Account $account, int $websiteId): string
    {
        return $this->validator->validate($account, $websiteId, $this->timezone->date()->format('Y-m-d'));
    }

    /**
     * Tells whether it is expired.
     *
     * @param Account $account
     * @return bool
     */
    public function isExpired(Account $account): bool
    {
        $expires = $account->getDateExpires();

        return $expires !== null && $expires < $this->timezone->date()->format('Y-m-d');
    }
}
