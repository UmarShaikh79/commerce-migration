<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Data;

/**
 * A company's credit. The balance is negative while the company owes money.
 */
class Credit
{
    /** @var int */
    private int $id;

    /** @var float|null */
    private ?float $limit;

    /** @var float */
    private float $balance;

    /** @var string */
    private string $currency;

    /** @var bool */
    private bool $exceed;

    /**
     * Constructor.
     *
     * @param int $id
     * @param float|null $limit
     * @param float $balance
     * @param string $currency
     * @param bool $exceed
     */
    public function __construct(
        int $id = 0,
        ?float $limit = null,
        float $balance = 0.0,
        string $currency = '',
        bool $exceed = false
    ) {
        $this->id = $id;
        $this->limit = $limit;
        $this->balance = $balance;
        $this->currency = $currency;
        $this->exceed = $exceed;
    }

    /**
     * Row id, 0 when there is none yet.
     *
     * @return int
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * The limit, null when none is set.
     *
     * @return float|null
     */
    public function getLimit(): ?float
    {
        return $this->limit;
    }

    /**
     * Balance.
     *
     * @return float
     */
    public function getBalance(): float
    {
        return $this->balance;
    }

    /**
     * Currency.
     *
     * @return string
     */
    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * Whether purchases may go over the limit.
     *
     * @return bool
     */
    public function isExceedAllowed(): bool
    {
        return $this->exceed;
    }

    /**
     * What can still be bought on account.
     *
     * @return float
     */
    public function getAvailable(): float
    {
        return round((float) $this->limit + $this->balance, 4);
    }

    /**
     * Whether a purchase fits.
     *
     * @param float $amount
     * @return bool
     */
    public function allows(float $amount): bool
    {
        return $this->exceed || round($amount, 4) <= $this->getAvailable();
    }
}
