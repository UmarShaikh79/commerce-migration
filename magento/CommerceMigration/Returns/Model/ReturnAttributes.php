<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Model;

use CommerceMigration\Returns\Api\ReturnAttributesInterface;
use CommerceMigration\Returns\Data\Attribute;
use CommerceMigration\Returns\Model\Api\ReturnAttribute;
use CommerceMigration\Returns\Model\ResourceModel\Attributes;
use Magento\Framework\Exception\NoSuchEntityException;

/**
 * The return fields for the API.
 */
class ReturnAttributes implements ReturnAttributesInterface
{
    private const STANDARD = ['resolution', 'condition', 'reason', 'reason_other'];

    private Attributes $attributes;

    public function __construct(Attributes $attributes)
    {
        $this->attributes = $attributes;
    }

    /**
     * @inheritdoc
     */
    public function getByCode(string $attributeCode)
    {
        $all = $this->attributes->all();
        if (!isset($all[$attributeCode])) {
            throw new NoSuchEntityException(__('There is no return field "%1".', $attributeCode));
        }

        return new ReturnAttribute($all[$attributeCode]);
    }

    /**
     * The fields are shown on one form, so every form code gives the visible ones.
     *
     * @inheritdoc
     */
    public function getByForm(string $formCode): array
    {
        return $this->wrap(array_filter($this->attributes->all(), static fn (Attribute $a) => $a->visible));
    }

    /**
     * @inheritdoc
     */
    public function getAll(): array
    {
        return $this->wrap($this->attributes->all());
    }

    /**
     * @inheritdoc
     */
    public function getCustom(): array
    {
        return $this->wrap(array_diff_key($this->attributes->all(), array_flip(self::STANDARD)));
    }

    private function wrap(array $attributes): array
    {
        return array_values(array_map(static fn (Attribute $a) => new ReturnAttribute($a), $attributes));
    }
}
