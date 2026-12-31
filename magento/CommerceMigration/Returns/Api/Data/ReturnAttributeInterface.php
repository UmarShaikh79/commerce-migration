<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Api\Data;

/**
 * A field a customer fills in for each returned item.
 *
 * @api
 */
interface ReturnAttributeInterface
{
    /**
     * @return string
     */
    public function getAttributeCode(): string;

    /**
     * @return string
     */
    public function getFrontendInput(): string;

    /**
     * @return string
     */
    public function getFrontendLabel(): string;

    /**
     * @return bool
     */
    public function getIsRequired(): bool;

    /**
     * @return bool
     */
    public function getIsVisible(): bool;

    /**
     * @return int
     */
    public function getSortOrder(): int;

    /**
     * @return \CommerceMigration\Returns\Api\Data\ReturnAttributeOptionInterface[]
     */
    public function getOptions(): array;
}
