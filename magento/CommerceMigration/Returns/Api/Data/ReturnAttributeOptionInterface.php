<?php
/**
 * @package CommerceMigration_Returns
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Returns\Api\Data;

/**
 * One choice of a return field.
 *
 * @api
 */
interface ReturnAttributeOptionInterface
{
    /**
     * @return string
     */
    public function getValue(): string;

    /**
     * @return string
     */
    public function getLabel(): string;
}
