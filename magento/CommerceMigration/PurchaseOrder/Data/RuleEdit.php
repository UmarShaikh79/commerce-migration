<?php
/**
 * @package CommerceMigration_PurchaseOrder
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\PurchaseOrder\Data;

/**
 * A rule as the form sends it.
 */
class RuleEdit
{
    /** @var string */
    private string $name;

    /** @var string */
    private string $description;

    /** @var bool */
    private bool $active;

    /** @var string */
    private string $attribute;

    /** @var string */
    private string $operator;

    /** @var float */
    private float $value;

    /** @var string[] */
    private array $approvers;

    /** @var int[] */
    private array $appliesTo;

    /**
     * Constructor.
     *
     * @param string $name
     * @param string $description
     * @param bool $active
     * @param string $attribute
     * @param string $operator
     * @param float $value
     * @param string[] $approvers "admin", "manager" or a role id.
     * @param int[] $appliesTo Role ids; none means every role.
     */
    public function __construct(
        string $name,
        string $description,
        bool $active,
        string $attribute,
        string $operator,
        float $value,
        array $approvers,
        array $appliesTo
    ) {
        $this->name = $name;
        $this->description = $description;
        $this->active = $active;
        $this->attribute = $attribute;
        $this->operator = $operator;
        $this->value = $value;
        $this->approvers = $approvers;
        $this->appliesTo = $appliesTo;
    }

    /**
     * Get name.
     *
     * @return string
     */
    public function getName(): string
    {
        return $this->name;
    }

    /**
     * Get description.
     *
     * @return string
     */
    public function getDescription(): string
    {
        return $this->description;
    }

    /**
     * Tells whether it is active.
     *
     * @return bool
     */
    public function isActive(): bool
    {
        return $this->active;
    }

    /**
     * Get attribute.
     *
     * @return string
     */
    public function getAttribute(): string
    {
        return $this->attribute;
    }

    /**
     * Get operator.
     *
     * @return string
     */
    public function getOperator(): string
    {
        return $this->operator;
    }

    /**
     * Get value.
     *
     * @return float
     */
    public function getValue(): float
    {
        return $this->value;
    }

    /**
     * Get approvers.
     *
     * @return string[]
     */
    public function getApprovers(): array
    {
        return $this->approvers;
    }

    /**
     * Get applies to.
     *
     * @return int[]
     */
    public function getAppliesTo(): array
    {
        return $this->appliesTo;
    }
}
