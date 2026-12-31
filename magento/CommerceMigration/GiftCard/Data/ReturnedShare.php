<?php
/**
 * @package CommerceMigration_GiftCard
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\GiftCard\Data;

class ReturnedShare
{
    /** @var int */
    private int $accountId;

    /** @var string */
    private string $code;

    /** @var float */
    private float $amount;

    /**
     * Constructor.
     *
     * @param int $accountId
     * @param string $code
     * @param float $amount Base currency.
     */
    public function __construct(int $accountId, string $code, float $amount)
    {
        $this->accountId = $accountId;
        $this->code = $code;
        $this->amount = $amount;
    }

    /**
     * Get account id.
     *
     * @return int
     */
    public function getAccountId(): int
    {
        return $this->accountId;
    }

    /**
     * Get code.
     *
     * @return string
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * Get amount.
     *
     * @return float
     */
    public function getAmount(): float
    {
        return $this->amount;
    }
}
