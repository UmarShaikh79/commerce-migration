<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Model;

use CommerceMigration\GiftCard\Api\AccountManagementInterface;
use CommerceMigration\GiftCard\Api\Data\AccountDetailsInterface;
use CommerceMigration\GiftCard\Api\Data\AccountDetailsInterfaceFactory;
use CommerceMigration\GiftCard\Data\AccountInputFactory;
use CommerceMigration\GiftCard\Service\AccountReader;
use CommerceMigration\GiftCard\Service\AccountSaveService;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The API side of accounts. Changes go through the same service as the admin, so history is written.
 */
class AccountManagement implements AccountManagementInterface
{
    /** @var AccountReader */
    private AccountReader $reader;

    /** @var AccountSaveService */
    private AccountSaveService $saver;

    /** @var AccountInputFactory */
    private AccountInputFactory $inputs;

    /** @var AccountDetailsInterfaceFactory */
    private AccountDetailsInterfaceFactory $details;

    /**
     * Constructor.
     *
     * @param AccountReader $reader
     * @param AccountSaveService $saver
     * @param AccountInputFactory $inputs
     * @param AccountDetailsInterfaceFactory $details
     */
    public function __construct(
        AccountReader $reader,
        AccountSaveService $saver,
        AccountInputFactory $inputs,
        AccountDetailsInterfaceFactory $details
    ) {
        $this->reader = $reader;
        $this->saver = $saver;
        $this->inputs = $inputs;
        $this->details = $details;
    }

    /**
     * @inheritdoc
     */
    public function get(string $code): AccountDetailsInterface
    {
        $account = $this->reader->findByCode($code);
        if ($account === null) {
            throw new NoSuchEntityException(__('The gift card does not exist.'));
        }

        $details = $this->details->create();
        $details->setId((int) $account->getId())
            ->setCode($account->getCode())
            ->setBalance($account->getBalance())
            ->setStatus($account->getStatus())
            ->setWebsiteId($account->getWebsiteId())
            ->setIsRedeemable((bool) $account->getData('is_redeemable'))
            ->setDateExpires($account->getDateExpires());

        return $details;
    }

    /**
     * @inheritdoc
     */
    public function save(AccountDetailsInterface $account): AccountDetailsInterface
    {
        $id = $account->getCode() === '' ? 0 : $this->get($account->getCode())->getId();
        $input = $this->inputs->create();
        $input->setData('account_id', $id);
        $input->setData('status', $account->getStatus());
        $input->setData('is_redeemable', $account->getIsRedeemable());
        $input->setData('website_id', $account->getWebsiteId());
        $input->setData('balance', $account->getBalance());
        $input->setData('date_expires', $account->getDateExpires());
        $saved = $this->saver->save($input, (string) __('Through the API.'));

        return $this->get($this->reader->get($saved)->getCode());
    }
}
