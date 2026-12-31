<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Cron;

use CommerceMigration\GiftCard\Model\ResourceModel\Account;
use Magento\Framework\Stdlib\DateTime\TimezoneInterface;
use Magento\Store\Model\ScopeInterface;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Once a day, a card past its date shows as expired.
 */
class UpdateExpiryStates
{
    /** @var Account */
    private Account $accounts;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $storeManager;

    /** @var TimezoneInterface */
    private TimezoneInterface $timezone;

    /**
     * Constructor.
     *
     * @param Account $accounts
     * @param StoreManagerInterface $storeManager
     * @param TimezoneInterface $timezone
     */
    public function __construct(Account $accounts, StoreManagerInterface $storeManager, TimezoneInterface $timezone)
    {
        $this->accounts = $accounts;
        $this->storeManager = $storeManager;
        $this->timezone = $timezone;
    }

    /**
     * Run the job.
     *
     * @return void
     */
    public function execute(): void
    {
        foreach ($this->storeManager->getWebsites() as $website) {
            $zone = $this->timezone->getConfigTimezone(ScopeInterface::SCOPE_WEBSITE, $website->getId());
            $today = (new \DateTime('now', new \DateTimeZone($zone)))->format('Y-m-d');
            $this->accounts->updateExpiryStates((int) $website->getId(), $today);
        }
    }
}
