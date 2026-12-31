<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Service;

use Magento\Framework\Validator\EmailAddress;
use Magento\Store\Model\StoreManagerInterface;

/**
 * Emails the code of an existing account to someone.
 */
class SendCardService
{
    /** @var AccountReader */
    private AccountReader $reader;

    /** @var CardMailer */
    private CardMailer $mailer;

    /** @var StoreManagerInterface */
    private StoreManagerInterface $stores;

    /** @var EmailAddress */
    private EmailAddress $validator;

    /** @var BalanceService */
    private BalanceService $balances;

    /**
     * Constructor.
     *
     * @param AccountReader $reader
     * @param CardMailer $mailer
     * @param StoreManagerInterface $stores
     * @param EmailAddress $validator
     * @param BalanceService $balances
     */
    public function __construct(
        AccountReader $reader,
        CardMailer $mailer,
        StoreManagerInterface $stores,
        EmailAddress $validator,
        BalanceService $balances
    ) {
        $this->reader = $reader;
        $this->mailer = $mailer;
        $this->stores = $stores;
        $this->validator = $validator;
        $this->balances = $balances;
    }

    /**
     * Send the send card service.
     *
     * @param int $accountId
     * @param string $email
     * @param string $name
     * @param int $storeId The store view the email comes from; 0 for the card website's default.
     * @return bool
     */
    public function send(int $accountId, string $email, string $name, int $storeId = 0): bool
    {
        $account = $this->reader->get($accountId);
        if ($account === null) {
            return false;
        }

        if ($account->getStatus() !== 1) {
            return false;
        }

        if (!$this->validator->isValid($email)) {
            return false;
        }

        if ($storeId <= 0) {
            $website = $this->stores->getWebsite($account->getWebsiteId());
            $storeId = (int) $website->getDefaultStore()->getId();
        }

        if (!$this->mailer->sendAccount($email, $name, $account->getCode(), $account->getBalance(), $storeId)) {
            return false;
        }

        $this->balances->recordSent($accountId, $account->getBalance(), (string) __('Recipient: %1.', $email));

        return true;
    }
}
