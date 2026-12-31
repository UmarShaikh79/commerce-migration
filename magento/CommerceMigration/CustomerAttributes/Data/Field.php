<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Data;

/**
 * One custom attribute as a storefront form shows it.
 */
class Field
{
    /** @var int */
    private int $lineCount;

    /** @var string */
    private string $code;

    /** @var string */
    private string $label;

    /** @var string */
    private string $input;

    /** @var bool */
    private bool $required;

    /** @var array<string, string> */
    private array $options;

    /** @var string[] */
    private array $values;

    /**
     * Constructor.
     *
     * @param string $code
     * @param string $label
     * @param string $input
     * @param bool $required
     * @param array<string,string> $options
     * @param string[] $values
     * @param int $lineCount
     */
    public function __construct(
        string $code,
        string $label,
        string $input,
        bool $required,
        array $options,
        array $values,
        int $lineCount = 0
    ) {
        $this->code = $code;
        $this->label = $label;
        $this->input = $input;
        $this->required = $required;
        $this->options = $options;
        $this->values = $values;
        $this->lineCount = $lineCount;
    }

    /**
     * Code.
     *
     * @return string
     */
    public function getCode(): string
    {
        return $this->code;
    }

    /**
     * Label.
     *
     * @return string
     */
    public function getLabel(): string
    {
        return $this->label;
    }

    /**
     * Input type.
     *
     * @return string
     */
    public function getInput(): string
    {
        return $this->input;
    }

    /**
     * Whether a value is required.
     *
     * @return bool
     */
    public function isRequired(): bool
    {
        return $this->required;
    }

    /**
     * Value to label.
     *
     * @return array<string, string>
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * Chosen values.
     *
     * @return string[]
     */
    public function getValues(): array
    {
        return $this->values;
    }

    /**
     * Lines of a multiple line field.
     *
     * @return int
     */
    public function getLineCount(): int
    {
        return $this->lineCount;
    }
}
