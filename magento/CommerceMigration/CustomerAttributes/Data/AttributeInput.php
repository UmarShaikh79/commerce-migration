<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Data;

/**
 * What an administrator entered for one attribute.
 */
class AttributeInput
{
    /** @var AttributeSettings */
    private AttributeSettings $settings;

    /** @var int[] */
    private array $removedOptions;

    /** @var array<string, mixed> */
    private array $validateRules;

    /** @var int */
    private int $id;

    /** @var string */
    private string $entity;

    /** @var string */
    private string $code;

    /** @var string */
    private string $label;

    /** @var string */
    private string $input;

    /** @var bool */
    private bool $required;

    /** @var bool */
    private bool $visible;

    /** @var int */
    private int $sortOrder;

    /** @var string[] */
    private array $forms;

    /** @var string[] */
    private array $options;

    /**
     * Constructor.
     *
     * @param int $id
     * @param string $entity
     * @param string $code
     * @param string $label
     * @param string $input
     * @param bool $required
     * @param bool $visible
     * @param int $sortOrder
     * @param string[] $forms
     * @param string[] $options
     * @param int[] $removedOptions
     * @param array<string,mixed> $validateRules
     * @param AttributeSettings|null $settings
     */
    public function __construct(
        int $id,
        string $entity,
        string $code,
        string $label,
        string $input,
        bool $required,
        bool $visible,
        int $sortOrder,
        array $forms,
        array $options,
        array $removedOptions = [],
        array $validateRules = [],
        ?AttributeSettings $settings = null
    ) {
        $this->id = $id;
        $this->entity = $entity;
        $this->code = $code;
        $this->label = $label;
        $this->input = $input;
        $this->required = $required;
        $this->visible = $visible;
        $this->sortOrder = $sortOrder;
        $this->forms = $forms;
        $this->options = $options;
        $this->removedOptions = $removedOptions;
        $this->validateRules = $validateRules;
        $this->settings = $settings ?? new AttributeSettings();
    }

    /**
     * Attribute id, 0 for a new one.
     *
     * @return int
     */
    public function getId(): int
    {
        return $this->id;
    }

    /**
     * The entity: customer or customer_address.
     *
     * @return string
     */
    public function getEntity(): string
    {
        return $this->entity;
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
     * Whether the storefront shows it.
     *
     * @return bool
     */
    public function isVisible(): bool
    {
        return $this->visible;
    }

    /**
     * Position.
     *
     * @return int
     */
    public function getSortOrder(): int
    {
        return $this->sortOrder;
    }

    /**
     * Forms it is used in.
     *
     * @return string[]
     */
    public function getForms(): array
    {
        return $this->forms;
    }

    /**
     * Option labels for new options.
     *
     * @return string[]
     */
    public function getOptions(): array
    {
        return $this->options;
    }

    /**
     * Ids of the options to remove.
     *
     * @return int[]
     */
    public function getRemovedOptions(): array
    {
        return $this->removedOptions;
    }

    /**
     * Rules for typed text, in the form Magento keeps them.
     *
     * @return array<string, mixed>
     */
    public function getValidateRules(): array
    {
        return $this->validateRules;
    }

    /**
     * The less common settings.
     *
     * @return AttributeSettings
     */
    public function getSettings(): AttributeSettings
    {
        return $this->settings;
    }
}
