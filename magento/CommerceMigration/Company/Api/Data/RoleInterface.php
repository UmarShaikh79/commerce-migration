<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api\Data;

/**
 * A company role with its rights.
 */
interface RoleInterface
{
    /**
     * Get id.
     *
     * @return int|null
     */
    public function getId();

    /**
     * Set id.
     *
     * @param int $value
     * @return $this
     */
    public function setId($value);

    /**
     * Get role name.
     *
     * @return string|null
     */
    public function getRoleName();

    /**
     * Set role name.
     *
     * @param string $value
     * @return $this
     */
    public function setRoleName($value);

    /**
     * Get company id.
     *
     * @return int|null
     */
    public function getCompanyId();

    /**
     * Set company id.
     *
     * @param int $value
     * @return $this
     */
    public function setCompanyId($value);

    /**
     * Get permissions.
     *
     * @return \CommerceMigration\Company\Api\Data\PermissionInterface[]|null
     */
    public function getPermissions();

    /**
     * Set permissions.
     *
     * @param \CommerceMigration\Company\Api\Data\PermissionInterface[] $value
     * @return $this
     */
    public function setPermissions($value);
}
