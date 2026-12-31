<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Data;

use CommerceMigration\Company\Api\Data\PermissionInterface;
use Magento\Framework\DataObject;

/**
 * One right of a role.
 */
class Permission extends DataObject implements PermissionInterface
{
    /**
     * @inheritdoc
     */
    public function getId()
    {
        return $this->getData('id');
    }

    /**
     * @inheritdoc
     */
    public function setId($value)
    {
        return $this->setData('id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getRoleId()
    {
        return $this->getData('role_id');
    }

    /**
     * @inheritdoc
     */
    public function setRoleId($value)
    {
        return $this->setData('role_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getResourceId()
    {
        return $this->getData('resource_id');
    }

    /**
     * @inheritdoc
     */
    public function setResourceId($value)
    {
        return $this->setData('resource_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getPermission()
    {
        return $this->getData('permission');
    }

    /**
     * @inheritdoc
     */
    public function setPermission($value)
    {
        return $this->setData('permission', $value);
    }
}
