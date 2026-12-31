<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Data;

/**
 * One change of a company's balance, and why.
 */
class Operation
{
    /** @var float */
    private float $amount;

    /** @var int */
    private int $type;

    /** @var string */
    private string $currency;

    /** @var array<string, mixed> */
    private array $comment;

    /** @var string|null */
    private ?string $reference;

    /** @var string */
    private string $orderCurrency;

    /**
     * Constructor.
     *
     * @param float $amount
     * @param int $type
     * @param string $currency
     * @param array $comment
     * @param string|null $reference
     * @param string $orderCurrency
     */
    public function __construct(
        float $amount,
        int $type,
        string $currency = '',
        array $comment = [],
        ?string $reference = null,
        string $orderCurrency = ''
    ) {
        $this->amount = $amount;
        $this->type = $type;
        $this->currency = $currency;
        $this->comment = $comment;
        $this->reference = $reference;
        $this->orderCurrency = $orderCurrency;
    }

    /**
     * Added to the balance; negative for a purchase.
     *
     * @return float
     */
    public function getAmount(): float
    {
        return $this->amount;
    }

    /**
     * Kind of operation.
     *
     * @return int
     */
    public function getType(): int
    {
        return $this->type;
    }

    /**
     * Currency of the amount, empty for the credit's own.
     *
     * @return string
     */
    public function getCurrency(): string
    {
        return $this->currency;
    }

    /**
     * Stored as JSON.
     *
     * @return array
     */
    public function getComment(): array
    {
        return $this->comment;
    }

    /**
     * The customer's purchase order number.
     *
     * @return string|null
     */
    public function getReference(): ?string
    {
        return $this->reference;
    }

    /**
     * Currency the order was shown in, empty when the operation is not about an order.
     *
     * @return string
     */
    public function getOrderCurrency(): string
    {
        return $this->orderCurrency;
    }
}
