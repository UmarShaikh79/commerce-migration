<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Data;

/**
 * What an administrator or an integration asks to change on a company's credit.
 */
class LimitChange
{
    /** @var float|null */
    private ?float $limit;

    /** @var bool */
    private bool $exceed;

    /** @var string */
    private string $currency;

    /** @var float */
    private float $rate;

    /** @var string */
    private string $comment;

    /** @var bool */
    private bool $clear;

    /**
     * Constructor.
     *
     * @param float|null $limit
     * @param bool $exceed
     * @param string $currency Empty keeps the currency.
     * @param float $rate From the present currency to the new one.
     * @param string $comment
     * @param bool $clear Take the limit away. Without it, no limit given keeps the present one.
     */
    public function __construct(
        ?float $limit,
        bool $exceed,
        string $currency = '',
        float $rate = 0.0,
        string $comment = '',
        bool $clear = false
    ) {
        $this->limit = $limit;
        $this->exceed = $exceed;
        $this->currency = $currency;
        $this->rate = $rate;
        $this->comment = $comment;
        $this->clear = $clear;
    }

    /**
     * New limit, null when none is given.
     *
     * @return float|null
     */
    public function getLimit(): ?float
    {
        return $this->limit;
    }

    /**
     * May the company exceed the limit.
     *
     * @return bool
     */
    public function isExceedAllowed(): bool
    {
        return $this->exceed;
    }

    /**
     * New currency.
     *
     * @return string
     */
    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * Rate to the new currency.
     *
     * @return float
     */
    public function getRate(): float
    {
        return $this->rate;
    }

    /**
     * Reason given for the change.
     *
     * @return string
     */
    public function getComment(): string
    {
        return $this->comment;
    }

    /**
     * Is the limit taken away.
     *
     * @return bool
     */
    public function isCleared(): bool
    {
        return $this->clear;
    }
}
