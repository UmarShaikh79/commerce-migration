<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Api;

use CommerceMigration\Returns\Api\Data\ReturnAttributeInterface;
use CommerceMigration\Returns\Data\Attribute;

/**
 * A field of a return, read from the stored attribute.
 */
class ReturnAttribute implements ReturnAttributeInterface
{
    private Attribute $attribute;

    public function __construct(Attribute $attribute)
    {
        $this->attribute = $attribute;
    }

    /**
     * @inheritdoc
     */
    public function getAttributeCode(): string
    {
        return $this->attribute->code;
    }

    /**
     * @inheritdoc
     */
    public function getFrontendInput(): string
    {
        return $this->attribute->input;
    }

    /**
     * @inheritdoc
     */
    public function getFrontendLabel(): string
    {
        return $this->attribute->label;
    }

    /**
     * @inheritdoc
     */
    public function getIsRequired(): bool
    {
        return $this->attribute->required;
    }

    /**
     * @inheritdoc
     */
    public function getIsVisible(): bool
    {
        return $this->attribute->visible;
    }

    /**
     * @inheritdoc
     */
    public function getSortOrder(): int
    {
        return $this->attribute->sortOrder;
    }

    /**
     * @inheritdoc
     */
    public function getOptions(): array
    {
        $options = [];
        foreach ($this->attribute->options as $value => $label) {
            $options[] = new ReturnAttributeOption((string) $value, (string) $label);
        }

        return $options;
    }
}
