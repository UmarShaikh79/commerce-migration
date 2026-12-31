<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Data;

/**
 * The less common settings of an attribute.
 */
class AttributeSettings
{
    /** @var array */
    private array $values;

    /**
     * Constructor.
     *
     * @param array $values
     */
    public function __construct(array $values = [])
    {
        $this->values = $values;
    }

    /**
     * Lines of a multiple line field.
     *
     * @return int
     */
    public function getLineCount(): int
    {
        return (int) ($this->values['multiline_count'] ?? 0);
    }

    /**
     * Value a new record starts with.
     *
     * @return string
     */
    public function getDefaultValue(): string
    {
        return (string) ($this->values['default_value'] ?? '');
    }

    /**
     * What typed text is cleaned of before it is saved.
     *
     * @return string
     */
    public function getInputFilter(): string
    {
        return (string) ($this->values['input_filter'] ?? '');
    }

    /**
     * Labels by store view id.
     *
     * @return array<int, string>
     */
    public function getStoreLabels(): array
    {
        return (array) ($this->values['store_labels'] ?? []);
    }

    /**
     * Labels of existing options: option id => [store id => label], store 0 being the admin label.
     *
     * @return array<int, array<int, string>>
     */
    public function getOptionLabels(): array
    {
        return (array) ($this->values['option_labels'] ?? []);
    }

    /**
     * Position of existing options by id.
     *
     * @return array<int, int>
     */
    public function getOptionOrder(): array
    {
        return (array) ($this->values['option_order'] ?? []);
    }

    /**
     * Options chosen on a new record.
     *
     * @return int[]|null Null when the page did not ask.
     */
    public function getDefaultOptions(): ?array
    {
        return $this->values['default_options'] ?? null;
    }

    /**
     * Customer grid choices.
     *
     * @return array<string, int>
     */
    public function getGridFlags(): array
    {
        return (array) ($this->values['grid'] ?? []);
    }

    /**
     * The website the values are for, 0 for all websites.
     *
     * @return int
     */
    public function getWebsiteId(): int
    {
        return (int) ($this->values['website'] ?? 0);
    }
}
