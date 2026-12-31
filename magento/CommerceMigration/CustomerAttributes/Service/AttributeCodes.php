<?php
/**
 * @package CommerceMigration_CustomerAttributes
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\CustomerAttributes\Service;

use CommerceMigration\CustomerAttributes\Model\AttributeTypes;
use Magento\Eav\Model\Config;

/**
 * The custom attribute codes of customers and of addresses.
 */
class AttributeCodes
{
    /** @var Config */
    private Config $eavConfig;

    /** @var array<string, string[]> */
    private array $codes = [];

    /**
     * Constructor.
     *
     * @param Config $eavConfig
     */
    public function __construct(Config $eavConfig)
    {
        $this->eavConfig = $eavConfig;
    }

    /**
     * Codes of the customer attributes.
     *
     * @return string[]
     */
    public function customer(): array
    {
        return $this->of(AttributeTypes::CUSTOMER);
    }

    /**
     * Codes of the address attributes.
     *
     * @return string[]
     */
    public function address(): array
    {
        return $this->of(AttributeTypes::ADDRESS);
    }

    /**
     * The codes an administrator added to an entity.
     *
     * @param string $entity
     * @return string[]
     */
    private function of(string $entity): array
    {
        if (isset($this->codes[$entity])) {
            return $this->codes[$entity];
        }

        $this->codes[$entity] = [];
        foreach ($this->eavConfig->getEntityAttributes($entity) as $attribute) {
            if ($attribute->getIsUserDefined()) {
                $this->codes[$entity][] = (string) $attribute->getAttributeCode();
            }
        }

        return $this->codes[$entity];
    }
}
