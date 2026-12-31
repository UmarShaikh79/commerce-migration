<?php
/**
 * @package CommerceMigration_Company
 * @author Muhammad Umar
 * @license https://opensource.org/licenses/OSL-3.0 OSL-3.0
 */

declare(strict_types=1);

namespace CommerceMigration\Company\Data;

use CommerceMigration\Company\Api\Data\RoleInterface;
use Magento\Framework\DataObject;

/**
 * A company role with its rights.
 */
class Role extends DataObject implements RoleInterface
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
    public function getRoleName()
    {
        return $this->getData('role_name');
    }

    /**
     * @inheritdoc
     */
    public function setRoleName($value)
    {
        return $this->setData('role_name', $value);
    }

    /**
     * @inheritdoc
     */
    public function getCompanyId()
    {
        return $this->getData('company_id');
    }

    /**
     * @inheritdoc
     */
    public function setCompanyId($value)
    {
        return $this->setData('company_id', $value);
    }

    /**
     * @inheritdoc
     */
    public function getPermissions()
    {
        return $this->getData('permissions');
    }

    /**
     * @inheritdoc
     */
    public function setPermissions($value)
    {
        return $this->setData('permissions', $value);
    }
}
