<?php
/**
 * @package CommerceMigration_NegotiableQuote
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\NegotiableQuote\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Store\Model\ScopeInterface;

/**
 * The settings of quotes, at the paths Commerce uses.
 */
class Config
{
    /** @var ScopeConfigInterface */
    private ScopeConfigInterface $scopeConfig;

    /**
     * Constructor.
     *
     * @param ScopeConfigInterface $scopeConfig
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig
    ) {
        $this->scopeConfig = $scopeConfig;
    }

    /**
     * Whether quotes are on.
     *
     * @param int|null $storeId
     * @return bool
     */
    public function isEnabled(?int $storeId = null): bool
    {
        $path = 'btob/website_configuration/negotiablequote_active';

        return $this->scopeConfig->isSetFlag($path, ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * The smallest cart total a quote may be asked for.
     *
     * @param int $storeId
     * @return float
     */
    public function minimumAmount(int $storeId): float
    {
        return (float) $this->value('quote/general/minimum_amount', $storeId);
    }

    /**
     * What the buyer is told when the cart is below the minimum.
     *
     * @param int $storeId
     * @return string
     */
    public function minimumMessage(int $storeId): string
    {
        return $this->value('quote/general/minimum_amount_message', $storeId);
    }

    /**
     * How long a quote stays open: a number and a unit (day, week or month).
     *
     * @param int|null $storeId
     * @return string
     */
    public function expirationPeriod(?int $storeId = null): string
    {
        $number = (int) $this->value('quote/general/default_expiration_period', $storeId);
        if ($number <= 0) {
            return '';
        }

        $unit = $this->value('quote/general/default_expiration_period_time', $storeId);
        $unit = in_array($unit, ['day', 'week', 'month'], true) ? $unit : 'day';

        return '+' . $number . ' ' . $unit;
    }

    /**
     * File extensions that may be attached.
     *
     * @return string[]
     */
    public function fileFormats(): array
    {
        $formats = strtolower($this->value('quote/attached_files/file_formats'));

        return array_values(array_filter(array_map('trim', explode(',', $formats))));
    }

    /**
     * Largest attachment in megabytes; zero is no limit of its own.
     *
     * @return float
     */
    public function maximumFileSize(): float
    {
        return (float) $this->value('quote/attached_files/maximum_file_size');
    }

    /**
     * Whether quote mails are sent.
     *
     * @param int $storeId
     * @return bool
     */
    public function sendsMail(int $storeId): bool
    {
        return $this->scopeConfig->isSetFlag('sales_email/quote/enabled', ScopeInterface::SCOPE_STORE, $storeId);
    }

    /**
     * One value under sales_email/quote.
     *
     * @param string $field
     * @param int $storeId
     * @return string
     */
    public function mailSetting(string $field, int $storeId): string
    {
        return $this->value('sales_email/quote/' . $field, $storeId);
    }

    /**
     * A setting as text.
     *
     * @param string $path
     * @param int|null $storeId
     * @return string
     */
    private function value(string $path, ?int $storeId = null): string
    {
        return trim((string) $this->scopeConfig->getValue($path, ScopeInterface::SCOPE_STORE, $storeId));
    }
}
