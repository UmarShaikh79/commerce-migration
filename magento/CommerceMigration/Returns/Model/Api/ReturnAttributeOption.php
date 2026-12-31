<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model\Api;

use CommerceMigration\Returns\Api\Data\ReturnAttributeOptionInterface;

/**
 * One choice of a return field.
 */
class ReturnAttributeOption implements ReturnAttributeOptionInterface
{
    private string $value;

    private string $label;

    public function __construct(string $value = '', string $label = '')
    {
        $this->value = $value;
        $this->label = $label;
    }

    /**
     * @inheritdoc
     */
    public function getValue(): string
    {
        return $this->value;
    }

    /**
     * @inheritdoc
     */
    public function getLabel(): string
    {
        return $this->label;
    }
}
