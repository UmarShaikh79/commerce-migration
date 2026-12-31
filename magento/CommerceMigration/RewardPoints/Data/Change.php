<?php
/**
 * @package CommerceMigration_RewardPoints
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\RewardPoints\Data;

/**
 * One change of a points balance, and why.
 */
class Change
{
    /** @var int */
    private int $delta;

    /** @var int */
    private int $action;

    /** @var string */
    private string $comment;

    /** @var int|null */
    private ?int $entity;

    /** @var float */
    private float $currencyDelta;

    /** @var string */
    private string $orderNumber;

    /** @var array<string, mixed> */
    private array $details;

    /**
     * Constructor.
     *
     * @param int $delta
     * @param int $action
     * @param string $comment
     * @param int|null $entity The order it belongs to.
     * @param float $currencyDelta
     * @param string $orderNumber
     * @param array<string,mixed> $details Kept with the history entry.
     */
    public function __construct(
        int $delta,
        int $action,
        string $comment = '',
        ?int $entity = null,
        float $currencyDelta = 0.0,
        string $orderNumber = '',
        array $details = []
    ) {
        $this->delta = $delta;
        $this->action = $action;
        $this->comment = $comment;
        $this->entity = $entity;
        $this->currencyDelta = $currencyDelta;
        $this->orderNumber = $orderNumber;
        $this->details = $details;
    }

    /**
     * What is stored with the history entry.
     *
     * @return array<string, mixed>
     */
    public function getDetails(): array
    {
        $order = $this->orderNumber === '' ? [] : ['increment_id' => $this->orderNumber];

        return $order + $this->details;
    }

    /**
     * Points to add, negative to take.
     *
     * @return int
     */
    public function getDelta(): int
    {
        return $this->delta;
    }

    /**
     * What happened.
     *
     * @return int
     */
    public function getAction(): int
    {
        return $this->action;
    }

    /**
     * Comment.
     *
     * @return string
     */
    public function getComment(): string
    {
        return $this->comment;
    }

    /**
     * Order id.
     *
     * @return int|null
     */
    public function getEntity(): ?int
    {
        return $this->entity;
    }

    /**
     * Money the points stand for.
     *
     * @return float
     */
    public function getCurrencyDelta(): float
    {
        return $this->currencyDelta;
    }

    /**
     * Number of the order behind the change, empty without one.
     *
     * @return string
     */
    public function getOrderNumber(): string
    {
        return $this->orderNumber;
    }
}
