<?php
/**
 * @package CommerceMigration_CompanyCredit
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CompanyCredit\Data;

/**
 * One history row ready to be shown.
 */
class HistoryEntry
{
    /** @var array */
    private array $values;

    /**
     * Constructor.
     *
     * @param array $values
     */
    public function __construct(array $values)
    {
        $this->values = $values;
    }

    /**
     * Row id.
     *
     * @return int
     */
    public function getId(): int
    {
        return (int) $this->values['id'];
    }

    /**
     * Stored type number.
     *
     * @return int
     */
    public function getType(): int
    {
        return (int) $this->values['type'];
    }

    /**
     * Date as stored.
     *
     * @return string
     */
    public function getDate(): string
    {
        return (string) $this->values['date'];
    }

    /**
     * Operation in words.
     *
     * @return string
     */
    public function getOperation(): string
    {
        return (string) $this->values['operation'];
    }

    /**
     * Amount of the operation in the operation currency.
     *
     * @return float
     */
    public function getAmount(): float
    {
        return (float) $this->values['amount'];
    }

    /**
     * Currency of the amount.
     *
     * @return string
     */
    public function getAmountCurrency(): string
    {
        return (string) $this->values['amount_currency'];
    }

    /**
     * Amount in the credit currency.
     *
     * @return float
     */
    public function getCreditAmount(): float
    {
        return (float) $this->values['credit_amount'];
    }

    /**
     * Amount in the currency of the operation.
     *
     * @return float
     */
    public function getOperationAmount(): float
    {
        return (float) $this->values['operation_amount'];
    }

    /**
     * How many units of the operation currency made one of the credit currency, empty when they are the same.
     *
     * @return string
     */
    public function getDisplayRate(): string
    {
        $inCredit = $this->getCreditAmount();
        if ($this->getAmountCurrency() === $this->getCurrency()) {
            return '';
        }

        if (!$inCredit) {
            return '';
        }

        return number_format(abs($this->getOperationAmount() / $inCredit), 4);
    }

    /**
     * Outstanding balance after it.
     *
     * @return float
     */
    public function getBalance(): float
    {
        return (float) $this->values['balance'];
    }

    /**
     * Available credit after it.
     *
     * @return float
     */
    public function getAvailable(): float
    {
        return (float) $this->values['available'];
    }

    /**
     * Credit limit after it.
     *
     * @return float
     */
    public function getLimit(): float
    {
        return (float) $this->values['limit'];
    }

    /**
     * Credit currency.
     *
     * @return string
     */
    public function getCurrency(): string
    {
        return (string) $this->values['currency'];
    }

    /**
     * Reference number.
     *
     * @return string
     */
    public function getReference(): string
    {
        return (string) $this->values['reference'];
    }

    /**
     * Comment and system notes.
     *
     * @return string
     */
    public function getComment(): string
    {
        return (string) $this->values['comment'];
    }

    /**
     * Who made it.
     *
     * @return string
     */
    public function getActor(): string
    {
        return (string) $this->values['actor'];
    }

    /**
     * User type of who made it.
     *
     * @return int
     */
    public function getActorType(): int
    {
        return (int) $this->values['actor_type'];
    }
}
