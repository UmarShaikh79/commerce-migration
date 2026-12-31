<?php
/**
 * @package CommerceMigration_StoreCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\StoreCredit\Data;

/**
 * One customer's credit on one website.
 */
class Balance
{
    /** @var int */
    private int $balanceId;

    /** @var float */
    private float $amount;

    /**
     * Constructor.
     *
     * @param int $balanceId
     * @param float $amount
     */
    public function __construct(int $balanceId = 0, float $amount = 0.0)
    {
        $this->balanceId = $balanceId;
        $this->amount = $amount;
    }

    /**
     * Get the row id, 0 when the customer has none yet.
     *
     * @return int
     */
    public function getBalanceId(): int
    {
        return $this->balanceId;
    }

    /**
     * Get the amount in the website's base currency.
     *
     * @return float
     */
    public function getAmount(): float
    {
        return $this->amount;
    }
}
