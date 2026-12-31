<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api;

/**
 * May this customer do this, as a member of their company?
 */
interface PermissionCheckerInterface
{
    /**
     * Is allowed.
     *
     * @param int $customerId
     * @param string $resourceId
     * @return bool
     */
    public function isAllowed(int $customerId, string $resourceId): bool;
}
