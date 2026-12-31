<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Mapper;

use CommerceMigration\GiftCard\Data\AccountInput;
use CommerceMigration\GiftCard\Data\AccountInputFactory;
use Magento\Framework\Stdlib\DateTime\Filter\Date as DateFilter;

/**
 * Turns the posted form into an AccountInput. A code is never taken from the form.
 */
class AccountInputMapper
{
    /** @var \CommerceMigration\GiftCard\Data\AccountInputFactory */
    private AccountInputFactory $inputFactory;

    /** @var \Magento\Framework\Stdlib\DateTime\Filter\Date */
    private DateFilter $dateFilter;

    /**
     * Constructor.
     *
     * @param AccountInputFactory $inputFactory
     * @param DateFilter $dateFilter
     */
    public function __construct(AccountInputFactory $inputFactory, DateFilter $dateFilter)
    {
        $this->inputFactory = $inputFactory;
        $this->dateFilter = $dateFilter;
    }

    /**
     * Map.
     *
     * @param array $post
     * @return AccountInput
     */
    public function map(array $post): AccountInput
    {
        $balance = trim((string) ($post['balance'] ?? ''));
        $expires = trim((string) ($post['date_expires'] ?? ''));
        $input = $this->inputFactory->create();
        $input->setData('account_id', (int) ($post['giftcardaccount_id'] ?? 0));
        $input->setData('status', (int) !empty($post['status']));
        $input->setData('is_redeemable', !empty($post['is_redeemable']));
        $input->setData('website_id', (int) ($post['website_id'] ?? 0));
        $input->setData('balance', is_numeric($balance) ? (float) $balance : null);
        $input->setData('date_expires', $this->date($expires));

        return $input;
    }

    /**
     * The form posts a date in the admin's locale format; it is stored as year-month-day.
     *
     * @param string $value
     * @return string|null What could not be read is returned as it is, for the validator to refuse.
     */
    private function date(string $value): ?string
    {
        if ($value === '') {
            return null;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value)) {
            return substr($value, 0, 10);
        }

        try {
            return substr((string) $this->dateFilter->filter($value), 0, 10);
        } catch (\Exception $exception) {
            return $value;
        }
    }
}
