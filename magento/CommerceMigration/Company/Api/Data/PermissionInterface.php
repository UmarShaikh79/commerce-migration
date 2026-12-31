<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Api\Data;

/**
 * One right of a role.
 */
interface PermissionInterface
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
     * Get role id.
     *
     * @return int|null
     */
    public function getRoleId();

    /**
     * Set role id.
     *
     * @param int $value
     * @return $this
     */
    public function setRoleId($value);

    /**
     * Get resource id.
     *
     * @return string|null
     */
    public function getResourceId();

    /**
     * Set resource id.
     *
     * @param string $value
     * @return $this
     */
    public function setResourceId($value);

    /**
     * Get permission.
     *
     * @return string|null
     */
    public function getPermission();

    /**
     * Set permission.
     *
     * @param string $value
     * @return $this
     */
    public function setPermission($value);
}
