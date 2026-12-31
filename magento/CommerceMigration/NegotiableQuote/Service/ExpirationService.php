<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Service;

use CommerceMigration\NegotiableQuote\Model\Config;
use CommerceMigration\NegotiableQuote\Model\ResourceModel\Quotes;
use CommerceMigration\NegotiableQuote\Model\Status;
use CommerceMigration\NegotiableQuote\Service\Mailer;

/**
 * The end date of a quote: its default, the daily expiry and the reminders.
 */
class ExpirationService
{
    /** @var Config */
    private Config $config;

    /** @var Quotes */
    private Quotes $quotes;

    /** @var Status */
    private Status $status;

    /** @var Mailer */
    private Mailer $mailer;

    /**
     * Constructor.
     *
     * @param Config $config
     * @param Quotes $quotes
     * @param Status $status
     * @param Mailer $mailer
     */
    public function __construct(
        Config $config,
        Quotes $quotes,
        Status $status,
        Mailer $mailer
    ) {
        $this->config = $config;
        $this->quotes = $quotes;
        $this->status = $status;
        $this->mailer = $mailer;
    }

    /**
     * The end date a quote gets when nobody names one.
     *
     * @param int $storeId
     * @return string|null
     */
    public function defaultDate(int $storeId): ?string
    {
        $period = $this->config->expirationPeriod($storeId);

        return $period === '' ? null : gmdate('Y-m-d', (int) strtotime($period));
    }

    /**
     * Tells whether it is expired.
     *
     * @param array<string,mixed> $quote
     * @return bool
     */
    public function isExpired(array $quote): bool
    {
        $date = (string) ($quote['expiration_period'] ?? '');

        return $date > '1000-01-01' && $date < gmdate('Y-m-d');
    }

    /**
     * Once a day: a quote waiting for the store gets more time, any other expires.
     *
     * @return void
     */
    public function expire(): void
    {
        foreach ($this->quotes->overdue(gmdate('Y-m-d')) as $row) {
            $quoteId = (int) $row['quote_id'];
            $quote = $this->quotes->find($quoteId);
            if ($quote === []) {
                continue;
            }

            if ($this->status->sellerMay(Status::SEND, (string) $row['status'])) {
                $date = $this->defaultDate((int) $quote['store_id']);
                $this->quotes->update($quoteId, ['expiration_period' => $date, 'status_email_notification' => 0]);
                $quote['expiration_period'] = $date;
                $this->mailer->toSeller($quote, 'expire_reset_template', (string) __('Quote expiry date moved'));
                continue;
            }

            $this->quotes->update($quoteId, ['status' => Status::EXPIRED, 'shipping_price' => null]);
            $this->quotes->addHistory($quoteId, Status::EXPIRED, 0, true);
        }
    }

    /**
     * Once a day: say which quotes end in two days, then in one.
     *
     * @return void
     */
    public function remind(): void
    {
        $this->remindBy('+2 day', 1, 'expire_two_days_template', true);
        $this->remindBy('+1 day', 2, 'expire_one_day_template', false);
    }

    /**
     * Remind by.
     *
     * @param string $ahead
     * @param int $reminder
     * @param string $field
     * @param bool $seller
     * @return void
     */
    private function remindBy(string $ahead, int $reminder, string $field, bool $seller): void
    {
        $date = gmdate('Y-m-d', (int) strtotime($ahead));
        foreach ($this->quotes->endingBy($date, gmdate('Y-m-d'), $reminder) as $quoteId) {
            $quote = $this->quotes->find($quoteId);
            $subject = (string) __('Your quote expires soon');
            $this->mailer->toBuyer($quote, $field, $subject);
            if ($seller) {
                $this->mailer->toSeller($quote, $field, (string) __('A quote expires soon'));
            }

            $this->quotes->update($quoteId, ['status_email_notification' => $reminder]);
        }
    }
}
