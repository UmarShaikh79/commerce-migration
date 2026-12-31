<?php
/**
 * @package CommerceMigration
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Data\Safety;

use CommerceMigration\Data\AbstractData;

/**
 * What the rules need to know about this test copy.
 */
final class SafetyContext extends AbstractData
{
    private const BASE_URL = 'baseUrl';
    private const PAYMENT_CODES = 'paymentCodes';

    /**
     * @return string|null
     */
    public function getBaseUrl(): ?string
    {
        return $this->get(self::BASE_URL);
    }

    /**
     * @param string|null $baseUrl
     * @return self
     */
    public function setBaseUrl(?string $baseUrl): self
    {
        $this->set(self::BASE_URL, $baseUrl);

        return $this;
    }

    /**
     * @return string[]|null
     */
    public function getPaymentCodes(): ?array
    {
        return $this->get(self::PAYMENT_CODES);
    }

    /**
     * @param string[]|null $paymentCodes
     * @return self
     */
    public function setPaymentCodes(?array $paymentCodes): self
    {
        $this->set(self::PAYMENT_CODES, $paymentCodes);

        return $this;
    }
}
