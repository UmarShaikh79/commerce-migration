<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Api;

/**
 * Describes the fields of a return, under the addresses Commerce uses.
 *
 * @api
 */
interface ReturnAttributesInterface
{
    /**
     * @param string $attributeCode
     * @return \CommerceMigration\Returns\Api\Data\ReturnAttributeInterface
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    public function getByCode(string $attributeCode);

    /**
     * @param string $formCode
     * @return \CommerceMigration\Returns\Api\Data\ReturnAttributeInterface[]
     */
    public function getByForm(string $formCode): array;

    /**
     * @return \CommerceMigration\Returns\Api\Data\ReturnAttributeInterface[]
     */
    public function getAll(): array;

    /**
     * @return \CommerceMigration\Returns\Api\Data\ReturnAttributeInterface[]
     */
    public function getCustom(): array;
}
